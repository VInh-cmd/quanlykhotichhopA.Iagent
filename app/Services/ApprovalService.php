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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Workflow Engine duyệt nhiều cấp (DEV 3).
 *
 * Contract giữ nguyên cho DEV 1: submit($type, $referenceId, $requesterId), approve(), reject().
 * - Mỗi workflow có các bước (workflow_steps) sắp theo step_order, mỗi bước gán cho 1 vai trò.
 * - Bước có vai trò "manager" chỉ cho quản lý CÙNG phòng ban với người gửi duyệt.
 * - Admin luôn được duyệt thay.
 * - condition_rule (tuỳ chọn) dạng {"field":"days","op":">","value":3}: bước chỉ áp dụng khi điều kiện đúng,
 *   nếu không sẽ tự bỏ qua bước đó.
 */
class ApprovalService
{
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
                $request->update(['current_step' => $next->step_order]);
            }

            return $request->refresh();
        });
    }

    public function approve(ApprovalRequest $request, int $actorId, ?string $comment = null): ApprovalRequest
    {
        $actor = User::with('role')->findOrFail($actorId);
        $this->ensureCanAct($request, $actor);

        return DB::transaction(function () use ($request, $actor, $comment) {
            $step = $this->currentStep($request);
            $this->log($request, $actor->id, 'approved', $comment ?: 'Đã phê duyệt bước '.$step?->step_order);

            $next = $this->nextApplicableStep($request, $request->current_step);

            if ($next) {
                $request->update(['current_step' => $next->step_order]);
            } else {
                $request->update(['status' => 'approved']);
                $this->onFinalized($request, 'approved');
            }

            return $request->refresh();
        });
    }

    public function reject(ApprovalRequest $request, int $actorId, string $comment): ApprovalRequest
    {
        $actor = User::with('role')->findOrFail($actorId);
        $this->ensureCanAct($request, $actor);

        return DB::transaction(function () use ($request, $actor, $comment) {
            $this->log($request, $actor->id, 'rejected', $comment);
            $request->update(['status' => 'rejected']);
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
            $request->update(['status' => 'cancelled']);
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
        if (! $step || $user->role_id !== $step->role_id) {
            return false;
        }

        if ($step->role?->slug === 'manager') {
            return $request->requester?->department_id === $user->department_id;
        }

        return true;
    }

    /** Query các yêu cầu đang chờ mà user được quyền xử lý ở bước hiện tại. */
    public function pendingFor(User $user): Builder
    {
        $query = ApprovalRequest::query()
            ->with(['workflow', 'requester.department'])
            ->where('status', 'pending')
            ->latest();

        if ($user->hasRole('admin')) {
            return $query;
        }

        return $query
            ->where('requester_id', '!=', $user->id)
            ->whereExists(function ($q) use ($user) {
                $q->selectRaw('1')
                    ->from('workflow_steps')
                    ->whereColumn('workflow_steps.workflow_id', 'approval_requests.workflow_id')
                    ->whereColumn('workflow_steps.step_order', 'approval_requests.current_step')
                    ->where('workflow_steps.role_id', $user->role_id);
            })
            ->when($user->hasRole('manager'), fn ($q) => $q->whereHas(
                'requester',
                fn ($r) => $r->where('department_id', $user->department_id)
            ));
    }

    public function findFor(string $type, int $referenceId): ?ApprovalRequest
    {
        return ApprovalRequest::with(['histories.actor', 'workflow.steps.role'])
            ->where('reference_type', $type)
            ->where('reference_id', $referenceId)
            ->latest('id')
            ->first();
    }

    // ------------------------------------------------------------------

    protected function ensureCanAct(ApprovalRequest $request, User $actor): void
    {
        if (! $this->canAct($request->loadMissing('requester'), $actor)) {
            throw new InvalidArgumentException('Bạn không có quyền xử lý bước duyệt hiện tại của yêu cầu này.');
        }
    }

    protected function nextApplicableStep(ApprovalRequest $request, int $afterOrder): ?WorkflowStep
    {
        $steps = WorkflowStep::where('workflow_id', $request->workflow_id)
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
                // Đơn mua bị từ chối/huỷ -> chuyển sang Cancelled. Khi duyệt xong giữ nguyên Ordered để Kho nhập hàng.
                if (in_array($status, ['rejected', 'cancelled'], true)) {
                    Purchase::whereKey($request->reference_id)->update(['status' => PurchaseStatus::CANCELLED->value]);
                }
                break;
        }
    }

    protected function log(ApprovalRequest $request, int $actorId, string $action, ?string $comment): void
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
