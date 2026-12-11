<?php

use App\Http\Controllers\HR\ApprovalController;
use App\Http\Controllers\HR\AuditLogController;
use App\Http\Controllers\HR\LeaveRequestController;
use App\Http\Controllers\HR\OnboardingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HR Routes: Leave, Onboarding, Approvals, Audit/AI Logs (DEV 3)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('hr')->name('hr.')->group(function () {
    // Xin nghỉ phép (mọi nhân viên)
    Route::get('leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
    Route::get('leaves/create', [LeaveRequestController::class, 'create'])->name('leaves.create');
    Route::post('leaves', [LeaveRequestController::class, 'store'])->name('leaves.store');
    Route::get('leaves/{leave}', [LeaveRequestController::class, 'show'])->name('leaves.show');
    Route::post('leaves/{leave}/cancel', [LeaveRequestController::class, 'cancel'])->name('leaves.cancel');

    // Danh sách chờ duyệt (dùng chung cho nghỉ phép, mua hàng, onboarding)
    Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

    // Onboarding nhân viên mới
    // show/updateTask tự kiểm tra quyền trong controller (nhân viên mới xem được checklist của mình)
    Route::get('onboarding/{employee}', [OnboardingController::class, 'show'])
        ->whereNumber('employee')->name('onboarding.show');
    Route::post('onboarding/tasks/{task}', [OnboardingController::class, 'updateTask'])->name('onboarding.tasks.update');
    Route::middleware('role:hr,it,manager,admin')->group(function () {
        Route::get('onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
    });
    Route::middleware('role:hr,admin')->group(function () {
        Route::get('onboarding/create', [OnboardingController::class, 'create'])->name('onboarding.create');
        Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
        Route::post('onboarding/{employee}/tasks', [OnboardingController::class, 'addTask'])->name('onboarding.tasks.store');
    });

    // Nhật ký hệ thống & AI
    Route::middleware('role:admin,hr')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('ai-logs', [AuditLogController::class, 'aiLogs'])->name('ai-logs.index');
    });
    Route::post('ai/rerun', [AuditLogController::class, 'rerunAi'])->name('ai.rerun');
});
