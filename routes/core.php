<?php

use App\Http\Controllers\Core\DepartmentController;
use App\Http\Controllers\Core\ReportController;
use App\Http\Controllers\Core\RoleController;
use App\Http\Controllers\Core\UserController;
use App\Http\Controllers\Core\WorkflowController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Core Routes: Users, Departments, Roles, Workflow Builder, Reports, Stats API
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('core')->name('core.')->group(function () {
    // Quản lý nhân viên, phòng ban, vai trò (Admin + HR)
    Route::middleware('role:admin,hr')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');

        Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::post('roles/assign', [RoleController::class, 'assign'])->name('roles.assign');
    });

    // Workflow Builder (Admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('workflows', [WorkflowController::class, 'index'])->name('workflows.index');
        Route::get('workflows/{workflow}/edit', [WorkflowController::class, 'edit'])->name('workflows.edit');
        Route::put('workflows/{workflow}', [WorkflowController::class, 'update'])->name('workflows.update');
        Route::post('workflows/{workflow}/toggle', [WorkflowController::class, 'toggle'])->name('workflows.toggle');
    });

    // Lịch sử & Báo cáo
    Route::middleware('role:admin,hr,manager,approver')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/history', [ReportController::class, 'history'])->name('reports.history');
        Route::get('reports/history/export', [ReportController::class, 'export'])->name('reports.export');
    });

    // API JSON số liệu (DEV 2 dùng cho biểu đồ Dashboard)
    Route::get('api/stats', [ReportController::class, 'api'])->name('api.stats');
});
