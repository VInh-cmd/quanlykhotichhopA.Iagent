<?php

namespace App\Services\HR;

use App\Models\OnboardingChecklist;
use App\Models\User;
use App\Services\AI\AIService;
use App\Services\ApprovalService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OnboardingService
{
    /** Checklist mặc định cho nhân viên mới. offset = số ngày kể từ ngày bắt đầu làm. */
    public const DEFAULT_TASKS = [
        ['task_name' => 'Nộp hồ sơ cá nhân (CCCD, sơ yếu lý lịch, bằng cấp)', 'assigned_role_slug' => 'hr', 'offset' => 0],
        ['task_name' => 'Ký hợp đồng lao động', 'assigned_role_slug' => 'hr', 'offset' => 1],
        ['task_name' => 'Đăng ký BHXH, BHYT', 'assigned_role_slug' => 'hr', 'offset' => 7],
        ['task_name' => 'Cấp tài khoản email & hệ thống', 'assigned_role_slug' => 'it', 'offset' => 0],
        ['task_name' => 'Cấp máy tính / thiết bị làm việc', 'assigned_role_slug' => 'it', 'offset' => 1],
        ['task_name' => 'Giới thiệu phòng ban & giao người hướng dẫn', 'assigned_role_slug' => 'manager', 'offset' => 1],
        ['task_name' => 'Giao mục tiêu thử việc', 'assigned_role_slug' => 'manager', 'offset' => 3],
    ];

    public const ROLE_LABELS = [
        'hr' => 'Nhân sự',
        'it' => 'IT',
        'manager' => 'Quản lý trực tiếp',
    ];

    public const STATUSES = [
        'pending' => ['Chưa làm', 'text-gray-600 bg-gray-50 border-gray-200'],
        'in_progress' => ['Đang làm', 'text-sky-700 bg-sky-50 border-sky-200'],
        'completed' => ['Hoàn thành', 'text-green-700 bg-green-50 border-green-200'],
    ];

    public function __construct(
        protected ApprovalService $approvalService,
        protected AIService $aiService
    ) {}

    public function start(User $employee, Carbon $startDate, User $actor): void
    {
        if (OnboardingChecklist::where('employee_id', $employee->id)->exists()) {
            throw new InvalidArgumentException("{$employee->name} đã có checklist onboarding.");
        }

        DB::transaction(function () use ($employee, $startDate, $actor) {
            foreach (self::DEFAULT_TASKS as $task) {
                OnboardingChecklist::create([
                    'employee_id' => $employee->id,
                    'task_name' => $task['task_name'],
                    'assigned_role_slug' => $task['assigned_role_slug'],
                    'status' => 'pending',
                    'due_date' => $startDate->copy()->addDays($task['offset'])->toDateString(),
                ]);
            }

            $this->approvalService->submit('onboarding', $employee->id, $actor->id);
        });

        $this->aiService->analyze('OnboardingAgent', 'onboarding', $employee->id);
    }

    public function addTask(User $employee, array $data): OnboardingChecklist
    {
        return OnboardingChecklist::create([
            'employee_id' => $employee->id,
            'task_name' => $data['task_name'],
            'assigned_role_slug' => $data['assigned_role_slug'],
            'status' => 'pending',
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function canUpdate(OnboardingChecklist $task, User $user): bool
    {
        if ($user->hasRole('admin', 'hr')) {
            return true;
        }
        if (! $user->hasRole($task->assigned_role_slug)) {
            return false;
        }
        if ($task->assigned_role_slug === 'manager') {
            return $task->employee?->department_id === $user->department_id;
        }

        return true;
    }

    public function updateTask(OnboardingChecklist $task, array $data, User $user): void
    {
        if (! $this->canUpdate($task, $user)) {
            throw new InvalidArgumentException('Hạng mục này không thuộc bộ phận của bạn.');
        }

        $task->update([
            'status' => $data['status'],
            'notes' => $data['notes'] ?? $task->notes,
        ]);

        $this->aiService->analyze('OnboardingAgent', 'onboarding', $task->employee_id);
    }
}
