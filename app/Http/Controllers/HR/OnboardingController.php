<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\OnboardingChecklist;
use App\Models\User;
use App\Services\AI\AIService;
use App\Services\HR\OnboardingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OnboardingController extends Controller
{
    public function __construct(
        protected OnboardingService $onboardingService,
        protected AIService $aiService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $employees = User::with('department')
            ->whereIn('id', OnboardingChecklist::select('employee_id'))
            ->when($user->hasRole('manager') && ! $user->hasRole('hr', 'admin'),
                fn ($q) => $q->where('department_id', $user->department_id))
            ->orderBy('name')
            ->paginate(15);

        $today = now()->toDateString();
        $stats = OnboardingChecklist::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->selectRaw('employee_id, COUNT(*) as total_tasks')
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as done_tasks")
            ->selectRaw("SUM(CASE WHEN status <> 'completed' AND due_date < ? THEN 1 ELSE 0 END) as overdue_tasks", [$today])
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        // Việc của bộ phận tôi đang chờ làm
        $myTasks = OnboardingChecklist::with('employee')
            ->where('status', '!=', 'completed')
            ->when(! $user->hasRole('admin', 'hr'), fn ($q) => $q->where('assigned_role_slug', $user->role?->slug))
            ->orderBy('due_date')
            ->limit(10)
            ->get()
            ->filter(fn ($t) => $this->onboardingService->canUpdate($t, $user));

        return view('hr.onboarding.index', compact('employees', 'stats', 'myTasks'));
    }

    public function create()
    {
        $candidates = User::whereNotIn('id', OnboardingChecklist::select('employee_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('hr.onboarding.create', compact('candidates'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:users,id'],
            'start_date' => ['required', 'date'],
        ], [], ['employee_id' => 'nhân viên', 'start_date' => 'ngày bắt đầu làm']);

        $employee = User::findOrFail($data['employee_id']);

        try {
            $this->onboardingService->start($employee, Carbon::parse($data['start_date']), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('hr.onboarding.show', $employee)
            ->with('success', 'Đã tạo checklist onboarding và giao việc cho HR, IT, Quản lý.');
    }

    public function show(Request $request, User $employee)
    {
        $user = $request->user();
        abort_unless(
            $user->hasRole('admin', 'hr', 'it')
            || $user->id === $employee->id
            || ($user->hasRole('manager') && $user->department_id === $employee->department_id),
            403
        );

        $employee->load(['department', 'role']);
        $tasks = OnboardingChecklist::where('employee_id', $employee->id)
            ->orderBy('due_date')
            ->get()
            ->groupBy('assigned_role_slug');

        return view('hr.onboarding.show', [
            'employee' => $employee,
            'tasks' => $tasks,
            'aiLog' => $this->aiService->latestFor('onboarding', $employee->id),
            'service' => $this->onboardingService,
        ]);
    }

    public function addTask(Request $request, User $employee)
    {
        abort_unless($request->user()->hasRole('admin', 'hr'), 403);

        $data = $request->validate([
            'task_name' => ['required', 'string', 'max:200'],
            'assigned_role_slug' => ['required', 'in:'.implode(',', array_keys(OnboardingService::ROLE_LABELS))],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->onboardingService->addTask($employee, $data);

        return back()->with('success', 'Đã thêm hạng mục.');
    }

    public function updateTask(Request $request, OnboardingChecklist $task)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(OnboardingService::STATUSES))],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->onboardingService->updateTask($task, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã cập nhật hạng mục.');
    }
}
