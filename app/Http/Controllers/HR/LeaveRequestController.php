<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\AI\AIService;
use App\Services\ApprovalService;
use App\Services\HR\LeaveService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class LeaveRequestController extends Controller
{
    public function __construct(
        protected LeaveService $leaveService,
        protected ApprovalService $approvalService,
        protected AIService $aiService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $canSeeAll = $user->hasRole('hr', 'admin', 'manager');
        $scope = $canSeeAll && $request->query('scope') === 'all' ? 'all' : 'mine';

        $leaves = LeaveRequest::with('user.department')
            ->when($scope === 'mine', fn ($q) => $q->where('user_id', $user->id))
            ->when($scope === 'all' && $user->hasRole('manager') && ! $user->hasRole('hr', 'admin'),
                fn ($q) => $q->whereHas('user', fn ($u) => $u->where('department_id', $user->department_id)))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $year = now()->year;
        $balance = $this->leaveService->balanceFor($user, $year);
        $available = $this->leaveService->availableDays($user, $year);

        return view('hr.leaves.index', compact('leaves', 'balance', 'available', 'scope', 'canSeeAll'));
    }

    public function create(Request $request)
    {
        $available = $this->leaveService->availableDays($request->user(), now()->year);

        return view('hr.leaves.create', [
            'types' => LeaveService::TYPES,
            'available' => $available,
            'approverName' => $this->approvalService->resolveLineApprover($request->user())?->name,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'leave_type' => ['required', 'in:'.implode(',', array_keys(LeaveService::TYPES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [], [
            'leave_type' => 'loại nghỉ',
            'start_date' => 'từ ngày',
            'end_date' => 'đến ngày',
            'reason' => 'lý do',
            'attachment' => 'tệp đính kèm',
        ]);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('leave-attachments', 'public');
        }

        try {
            $leave = $this->leaveService->create($data, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('hr.leaves.show', $leave)
            ->with('success', 'Đã gửi đơn nghỉ phép. AI đang kiểm tra trùng lịch...');
    }

    public function show(Request $request, LeaveRequest $leave)
    {
        $leave->load('user.department');
        $approval = $this->approvalService->findFor('leave', $leave->id);
        $user = $request->user();

        $canAct = $approval && $this->approvalService->canAct($approval, $user);
        abort_unless(
            $leave->user_id === $user->id
            || $user->hasRole('hr', 'admin')
            || ($user->hasRole('manager') && $leave->user->department_id === $user->department_id)
            || $canAct,
            403
        );

        return view('hr.leaves.show', [
            'leave' => $leave,
            'approval' => $approval,
            'canAct' => $canAct,
            'currentStep' => $approval ? $this->approvalService->currentStep($approval) : null,
            'aiLog' => $this->aiService->latestFor('leave', $leave->id),
            'types' => LeaveService::TYPES,
        ]);
    }

    public function cancel(Request $request, LeaveRequest $leave)
    {
        abort_unless($leave->user_id === $request->user()->id, 403);

        try {
            $this->leaveService->cancel($leave, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã huỷ đơn nghỉ phép.');
    }
}
