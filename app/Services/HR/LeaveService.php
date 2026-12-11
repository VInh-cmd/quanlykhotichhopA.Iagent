<?php

namespace App\Services\HR;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\AI\AIService;
use App\Services\ApprovalService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeaveService
{
    public const TYPES = [
        'annual' => 'Nghỉ phép năm',
        'sick' => 'Nghỉ ốm',
        'unpaid' => 'Nghỉ không lương',
    ];

    public const STATUSES = [
        'pending' => ['Chờ duyệt', 'text-amber-700 bg-amber-50 border-amber-200'],
        'approved' => ['Đã duyệt', 'text-green-700 bg-green-50 border-green-200'],
        'rejected' => ['Từ chối', 'text-red-700 bg-red-50 border-red-200'],
        'cancelled' => ['Đã huỷ', 'text-gray-600 bg-gray-50 border-gray-200'],
    ];

    public function __construct(
        protected ApprovalService $approvalService,
        protected AIService $aiService
    ) {}

    /** Số ngày làm việc (bỏ Thứ 7, Chủ nhật). half_day = true -> 0.5 ngày khi nghỉ trong 1 ngày. */
    public function workingDays(Carbon $start, Carbon $end, bool $halfDay = false): float
    {
        $days = collect(CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()))
            ->filter(fn (Carbon $d) => ! $d->isWeekend())
            ->count();

        return ($halfDay && $days === 1) ? 0.5 : (float) $days;
    }

    public function balanceFor(User $user, ?int $year = null): LeaveBalance
    {
        return LeaveBalance::firstOrCreate(
            ['user_id' => $user->id, 'year' => $year ?? now()->year],
            ['total_days' => 12, 'used_days' => 0]
        );
    }

    /** Ngày phép năm còn lại, đã trừ cả các đơn đang chờ duyệt. */
    public function availableDays(User $user, int $year): float
    {
        $balance = $this->balanceFor($user, $year);
        $pending = LeaveRequest::where('user_id', $user->id)
            ->where('leave_type', 'annual')
            ->where('status', 'pending')
            ->whereYear('start_date', $year)
            ->sum('days');

        return (float) $balance->total_days - (float) $balance->used_days - (float) $pending;
    }

    public function create(array $data, User $user): LeaveRequest
    {
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);

        if ($start->year !== $end->year) {
            throw new InvalidArgumentException('Đơn nghỉ không được kéo dài sang năm khác, vui lòng tách 2 đơn.');
        }

        $days = $this->workingDays($start, $end, (bool) ($data['half_day'] ?? false));
        if ($days <= 0) {
            throw new InvalidArgumentException('Khoảng thời gian đã chọn không có ngày làm việc nào.');
        }

        if ($data['leave_type'] === 'annual' && $days > $this->availableDays($user, $start->year)) {
            throw new InvalidArgumentException('Không đủ ngày phép năm (đã tính cả các đơn đang chờ duyệt).');
        }

        $overlap = LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->exists();
        if ($overlap) {
            throw new InvalidArgumentException('Bạn đã có đơn nghỉ trùng khoảng thời gian này.');
        }

        $leave = DB::transaction(function () use ($data, $user, $start, $end, $days) {
            $leave = LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type' => $data['leave_type'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => $days,
                'reason' => $data['reason'] ?? null,
                'attachment_path' => $data['attachment_path'] ?? null,
                'status' => 'pending',
            ]);

            $this->approvalService->submit('leave', $leave->id, $user->id);

            return $leave->refresh();
        });

        $this->aiService->analyze('LeaveAgent', 'leave', $leave->id);

        return $leave;
    }

    public function cancel(LeaveRequest $leave, User $user): void
    {
        $approval = $this->approvalService->findFor('leave', $leave->id);
        if (! $approval) {
            throw new InvalidArgumentException('Không tìm thấy luồng duyệt của đơn này.');
        }
        $this->approvalService->cancel($approval, $user->id);
    }
}
