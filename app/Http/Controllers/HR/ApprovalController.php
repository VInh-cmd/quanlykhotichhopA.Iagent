<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ApprovalController extends Controller
{
    public function __construct(protected ApprovalService $approvalService) {}

    /** Danh sách chờ tôi duyệt + lịch sử tôi đã xử lý. */
    public function index(Request $request)
    {
        $user = $request->user();

        $pending = $this->approvalService->pendingFor($user)
            ->when($request->query('type'), fn ($q, $t) => $q->where('reference_type', $t))
            ->paginate(15, ['*'], 'pending_page')
            ->withQueryString();

        $history = ApprovalHistory::with(['request.requester', 'request.workflow'])
            ->where('actor_id', $user->id)
            ->whereIn('action', ['approved', 'rejected'])
            ->orderByDesc('acted_at')
            ->limit(20)
            ->get();

        return view('hr.approvals.index', compact('pending', 'history'));
    }

    public function approve(Request $request, ApprovalRequest $approval)
    {
        $data = $request->validate(['comment' => ['nullable', 'string', 'max:500']]);

        try {
            $this->approvalService->approve($approval, $request->user()->id, $data['comment'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã phê duyệt.');
    }

    public function reject(Request $request, ApprovalRequest $approval)
    {
        $data = $request->validate(['comment' => ['required', 'string', 'max:500']], [], ['comment' => 'lý do từ chối']);

        try {
            $this->approvalService->reject($approval, $request->user()->id, $data['comment']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã từ chối yêu cầu.');
    }

    /** Link tới chi tiết bản ghi gốc. */
    public static function referenceUrl(ApprovalRequest $approval): ?string
    {
        return match ($approval->reference_type) {
            'leave' => route('hr.leaves.show', $approval->reference_id),
            'onboarding' => route('hr.onboarding.show', $approval->reference_id),
            'purchase' => \Illuminate\Support\Facades\Route::has('warehouse.purchases.show')
                ? route('warehouse.purchases.show', $approval->reference_id) : null,
            default => null,
        };
    }
}
