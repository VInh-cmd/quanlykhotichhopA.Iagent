<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quản lý trực tiếp (line manager) của từng nhân viên.
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('department_id')
                ->constrained('users')->nullOnDelete();
        });

        // Người đang được chỉ định duyệt ở bước "quản lý trực tiếp" (đã tính chuyển cấp khi quản lý nghỉ phép).
        Schema::table('approval_requests', function (Blueprint $table) {
            $table->foreignId('current_approver_id')->nullable()->after('current_step')
                ->constrained('users')->nullOnDelete();
        });

        // Ghi nhận việc hệ thống tự chuyển người duyệt (không có người thao tác) -> actor có thể trống.
        Schema::table('approval_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('actor_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('approval_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('actor_id')->nullable(false)->change();
        });

        Schema::table('approval_requests', function (Blueprint $table) {
            $table->dropForeign(['current_approver_id']);
            $table->dropColumn('current_approver_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['manager_id']);
            $table->dropColumn('manager_id');
        });
    }
};
