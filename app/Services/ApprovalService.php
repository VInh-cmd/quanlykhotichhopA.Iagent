<?php

namespace App\Services;

use App\Enums\PurchaseStatus;
use App\Models\ApprovalHistory;
use App\Models\ApprovalRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Purchase;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Workflow Engine duyệt nhiều cấp (DEV 3).
 *
 * Contract giữ nguyên cho DEV 1: submit($type, $referenceId, $requesterId), approve(), reject().
 * - Mỗi workflow có các bước (workflow_steps) sắp theo step_order, mỗi bước gán cho 1 vai trò.
 * - Bước có vai trò "manager" = QUẢN LÝ TRỰC TIẾP của người gửi (users.manager_id), không phải theo phòng ban.
 *   Nếu quản lý đang nghỉ phép (đơn nghỉ đã duyệt bao trùm hôm nay) hoặc bị khoá, người duyệt chuyển lên
 *   quản lý cấp trên của quản lý đó, cứ thế lên tiếp. Không còn ai khả dụng -> chỉ Admin duyệt được.
 * - Các bước khác (vai trò như hr, procurement, approver...) ai có vai trò đó đều duyệt được.
 * - Admin luôn được duyệt thay.
 * - condition_rule (tuỳ chọn) dạng {"field":"days","op":">","value":3}: bước chỉ áp dụng khi điều kiện đúng,
 *   nếu không sẽ tự bỏ qua bước đó.
 */
class ApprovalService
{
    /** Slug vai trò đại diện cho bước "quản lý trực tiếp". */
    public const LINE_MANAGER_ROLE = 'manager';

    /** Giới hạn số cấp quản lý đi lên khi tìm người duyệt thay (chống vòng lặp dữ liệu). */
    public const MAX_ESCALATION_LEVELS = 10;

    public function submit(string $type, int $referenceId, int $requesterId): ApprovalRequest
    {
        $workflow = Workflow::with('steps')->where('type', $type)->first();
        if (! $workflow || ! $workflow->is_active) {
            throw new InvalidArgumentException('Luồng duyệt "'.$type.'" đang tắt hoặc chưa được cấu hình. Liên hệ quản trị viên.');
        }

        return DB::transaction(function () use ($workflow, $type, $referenceId, $requesterId) {
            $request = ApprovalRequest::create([
                'workflow_id' => $workflow->id,
                'requester_id' => $requesterId,
                'reference_type' => $type,
                'reference_id' => $referenceId,
                'current_step' => 0,
                'status' => 'pending',
            ]);

            $this->log($request, $requesterId, 'submitted', 'Khởi tạo yêu cầu phê duyệt');

            $next = $this->nextApplicableStep($request, 0);

            if (! $next) {
                // Workflow không có bước duyệt nào -> tự động duyệt.
                $request->update(['status' => 'approved']);
                $this->onFinalized($request, 'approved');
            } else {
                $this->activateStep($request, $next);
            }

            return $request->refresh();
        });
    }

    public function approve(ApprovalRequest $request, int $actorId, ?string $comment = null): ApprovalRequest
    {
        $actor = User::with('role')->findOrFail($actorId);
        $this->syncLineApprover($request);
        $this->ensureCanAct($request, $actor);

        return DB::transaction(function () use ($request, $actor, $comment) {
            $step = $this->currentStep($request);
            $this->log($request, $actor->id, 'approved', $comment ?: 'Đã phê duyệt bước '.$step?->step_order);

            $next = $this->nextApplicableStep($request, $request->current_step);

            if ($next) {
                $this->activateStep($request, $next);
            } else {
                $request->update(['status' => 'approved', 'current_approver_id' => null]);
                $this->onFinalized($request, 'approved');
            }

            return $request->refresh();
        });
    }

    public function reject(ApprovalRequest $request, int $actorId, string $comment): ApprovalRequest
    {
        $actor = User::with('role')->findOrFail($actorId);
        $this->syncLineApprover($request);
        $this->ensureCanAct($request, $actor);

        return DB::transaction(function () use ($request, $actor, $comment) {
            $this->log($request, $actor->id, 'rejected', $comment);
            $request->update(['status' => 'rejected', 'current_approver_id' => null]);
            $this->onFinalized($request, 'rejected');

            return $request->refresh();
        });
    }

    /** Người gửi tự huỷ khi yêu cầu còn đang chờ. */
    public function cancel(ApprovalRequest $request, int $actorId, ?string $comment = null): ApprovalRequest
    {
        if ($request->status !== 'pending' || $request->requester_id !== $actorId) {
            throw new InvalidArgumentException('Chỉ người gửi mới huỷ được yêu cầu đang chờ duyệt.');
        }

        return DB::transaction(function () use ($request, $actorId, $comment) {
            $this->log($request, $actorId, 'cancelled', $comment ?: 'Người gửi huỷ yêu cầu');
            $request->update(['status' => 'cancelled', 'current_approver_id' => null]);
            $this->onFinalized($request, 'cancelled');

            return $request->refresh();
        });
    }

    public function currentStep(ApprovalRequest $request): ?WorkflowStep
    {
        return WorkflowStep::with('role')
            ->where('workflow_id', $request->workflow_id)
            ->where('step_order', $request->current_step)
            ->first();
    }

    public function canAct(ApprovalRequest $request, User $user): bool
    {
        if ($request->status !== 'pending') {
            return false;
        }
        if ($user->hasRole('admin')) {
            return true;
        }
        if ($request->requester_id === $user->id) {
            return false; // không tự duyệt đơn của mình
        }

        $step = $this->currentStep($request);
        if (! $step) {
            return false;
        }

        if ($this->isLineManagerStep($step)) {
            return $request->current_approver_id !== null && (int) $request->current_approver_id === $user->id;
        }

        return $user->role_id === $step->role_id;
    }

    /**
     * Tìm quản lý trực tiếp khả dụng của người gửi: đi lên chuỗi quản lý (manager_id) và bỏ qua
     * người đang nghỉ phép hôm nay hoặc bị khoá. Trả về null nếu không còn ai.
     */
    public function resolveLineApprover(?User $requester, ?Carbon $on = null): ?User
    {
        if (! $requester) {
            return null;
        }

        $on ??= now();
        $seen = [$requester->id];
        $candidate = $requester->loadMissing('manager')->manager;

        for ($level = 0; $candidate && $level < self::MAX_ESCALATION_LEVELS; $level++) {
            if (in_array($candidate->id, $seen, true)) {
                break; // dữ liệu vòng lặp (A quản lý B, B quản lý A)
            }
            $seen[] = $candidate->id;

            if ($candidate->status === 'active' && ! $candidate->isOnLeaveOn($on)) {
                return $candidate;
            }

            $candidate = $candidate->manager;
        }

        return null;
    }

    /** Query các yêu cầu đang chờ mà user được quyền xử lý ở bước hiện tại. */
    public function pendingFor(User $user): Builder
    {
        $this->syncPendingLineApprovers();

        $query = ApprovalRequest::query()
            ->with(['workflow', 'requester.department', 'currentApprover'])
            ->where('status', 'pending')
            ->latest();

        if ($user->hasRole('admin')) {
            return $query;
        }

        return $query
            ->where('requester_id', '!=', $user->id)
            ->where(function ($q) use ($user) {
                // Bước quản lý trực tiếp: chỉ đúng người đang được chỉ định.
                $q->where('current_approver_id', $user->id)
                    // Bước theo vai trò: ai có vai trò đó (trừ bước quản lý trực tiếp).
                    ->orWhere(function ($r) use ($user) {
                        $r->whereNull('current_approver_id')
                            ->whereExists(function ($e) use ($user) {
                                $e->selectRaw('1')
                                    ->from('workflow_steps')
                                    ->join('roles', 'roles.id', '=', 'workflow_steps.role_id')
                                    ->whereColumn('workflow_steps.workflow_id', 'approval_requests.workflow_id')
                                    ->whereColumn('workflow_steps.step_order', 'approval_requests.current_step')
                                    ->where('workflow_steps.role_id', $user->role_id)
                                    ->where('roles.slug', '!=', self::LINE_MANAGER_ROLE);
                            });
                    });
            });
    }

    public function findFor(string $type, int $referenceId): ?ApprovalRequest
    {
        $approval = ApprovalRequest::where('reference_type', $type)
            ->where('reference_id', $referenceId)
            ->latest('id')
            ->first();

        if (! $approval) {
            return null;
        }

        $this->syncLineApprover($approval);

        return $approval->load(['histories.actor', 'workflow.steps.role', 'currentApprover']);
    }

    /**
     * Đồng bộ người duyệt ở bước quản lý trực tiếp với tình trạng nghỉ phép hiện tại.
     * Gọi khi quản lý nghỉ/quay lại làm việc, nên đơn đang chờ được chuyển lên cấp trên đúng lúc.
     */
    public function syncLineApprover(ApprovalRequest $request): ApprovalRequest
    {
        if ($request->status !== 'pending') {
            return $request;
        }

        $step = $this->currentStep($request);
        if (! $step || ! $this->isLineManagerStep($step)) {
            if ($request->current_approver_id !== null) {
                $request->update(['current_approver_id' => null]);
            }

            return $request;
        }

        $requester = $request->requester ?? User::find($request->requester_id);
        $resolved = $this->resolveLineApprover($requester);
        $newId = $resolved?->id;
        $oldId = $request->current_approver_id === null ? null : (int) $request->current_approver_id;

        if ($newId !== $oldId) {
            $request->update(['current_approver_id' => $newId]);

            $oldName = $oldId ? User::find($oldId)?->name : null;
            $comment = match (true) {
                $resolved && $oldName => "Chuyển người duyệt từ {$oldName} sang {$resolved->name} (quản lý trực tiếp đang nghỉ phép hoặc không khả dụng).",
                $resolved => "Gán người duyệt: {$resolved->name} (quản lý trực tiếp).",
                default => 'Không còn quản lý khả dụng trong chuỗi quản lý, chờ quản trị viên xử lý.',
            };
            $this->log($request, null, 'reassigned', $comment);
        }

        return $request;
    }

    // ------------------------------------------------------------------

    /** Chỉ định người duyệt cho bước mới (bước quản lý trực tiếp thì tìm người khả dụng ngay lúc này). */
    protected function activateStep(ApprovalRequest $request, WorkflowStep $step): void
    {
        $approverId = null;
        if ($this->isLineManagerStep($step)) {
            $approverId = $this->resolveLineApprover($request->loadMissing('requester')->requester)?->id;
        }

        $request->update(['current_step' => $step->step_order, 'current_approver_id' => $approverId]);
    }

    protected function isLineManagerStep(WorkflowStep $step): bool
    {
        return $step->loadMissing('role')->role?->slug === self::LINE_MANAGER_ROLE;
    }

    /** Các yêu cầu đang chờ ở bước quản lý trực tiếp -> đồng bộ lại người duyệt. */
    protected function syncPendingLineApprovers(): void
    {
        ApprovalRequest::with('requester')
            ->where('status', 'pending')
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('workflow_steps')
                    ->join('roles', 'roles.id', '=', 'workflow_steps.role_id')
                    ->whereColumn('workflow_steps.workflow_id', 'approval_requests.workflow_id')
                    ->whereColumn('workflow_steps.step_order', 'approval_requests.current_step')
                    ->where('roles.slug', self::LINE_MANAGER_ROLE);
            })
            ->get()
            ->each(fn (ApprovalRequest $r) => $this->syncLineApprover($r));
    }

    protected function ensureCanAct(ApprovalRequest $request, User $actor): void
    {
        if (! $this->canAct($request->loadMissing('requester'), $actor)) {
            throw new InvalidArgumentException('Bạn không có quyền xử lý bước duyệt hiện tại của yêu cầu này.');
        }
    }

    protected function nextApplicableStep(ApprovalRequest $request, int $afterOrder): ?WorkflowStep
    {
        $steps = WorkflowStep::with('role')
            ->where('workflow_id', $request->workflow_id)
            ->where('step_order', '>', $afterOrder)
            ->orderBy('step_order')
            ->get();

        foreach ($steps as $step) {
            if ($this->conditionPasses($step->condition_rule, $request)) {
                return $step;
            }
        }

        return null;
    }

    protected function conditionPasses(?array $rule, ApprovalRequest $request): bool
    {
        if (empty($rule) || empty($rule['field'])) {
            return true;
        }

        $subject = $this->reference($request);
        $actual = $subject?->{$rule['field']};
        $expected = $rule['value'] ?? null;

        return match ($rule['op'] ?? '=') {
            '>' => $actual > $expected,
            '>=' => $actual >= $expected,
            '<' => $actual < $expected,
            '<=' => $actual <= $expected,
            '!=' => $actual != $expected,
            default => $actual == $expected,
        };
    }

    protected function reference(ApprovalRequest $request): ?object
    {
        return match ($request->reference_type) {
            'leave' => LeaveRequest::find($request->reference_id),
            'purchase' => Purchase::find($request->reference_id),
            default => null,
        };
    }

    /** Đồng bộ trạng thái bản ghi gốc khi luồng duyệt kết thúc. */
    protected function onFinalized(ApprovalRequest $request, string $status): void
    {
        switch ($request->reference_type) {
            case 'leave':
                $leave = LeaveRequest::find($request->reference_id);
                if (! $leave) {
                    return;
                }
                $leave->update(['status' => $status]);

                if ($status === 'approved') {
                    $balance = LeaveBalance::firstOrCreate(
                        ['user_id' => $leave->user_id, 'year' => $leave->start_date->year],
                        ['total_days' => 12, 'used_days' => 0]
                    );
                    // Chỉ nghỉ phép năm mới trừ quỹ phép.
                    if ($leave->leave_type === 'annual') {
                        $balance->increment('used_days', $leave->days);
                    }
                }
                break;

            case 'purchase':
                // Duyệt xong -> Ordered (Kho được phép nhập hàng). Từ chối -> Cancelled.
                // Người gửi tự huỷ -> quay về Draft để sửa và gửi lại.
                $purchaseStatus = match ($status) {
                    'approved' => PurchaseStatus::ORDERED,
                    'rejected' => PurchaseStatus::CANCELLED,
                    'cancelled' => PurchaseStatus::DRAFT,
                };
                Purchase::whereKey($request->reference_id)->update(['status' => $purchaseStatus->value]);
                break;
        }
    }

    protected function log(ApprovalRequest $request, ?int $actorId, string $action, ?string $comment): void
    {
        ApprovalHistory::create([
            'request_id' => $request->id,
            'actor_id' => $actorId,
            'action' => $action,
            'comment' => $comment,
            'acted_at' => now(),
        ]);
    }
}
