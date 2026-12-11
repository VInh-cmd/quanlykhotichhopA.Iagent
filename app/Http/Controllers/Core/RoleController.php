<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * 8 vai trò cố định (slug dùng trong code phân quyền nên không cho sửa/xoá).
 * Màn hình cho phép sửa tên hiển thị, mô tả và gán nhanh vai trò cho nhân viên.
 */
class RoleController extends Controller
{
    public function index()
    {
        return view('core.roles.index', [
            'roles' => Role::withCount('users')->with(['users' => fn ($q) => $q->orderBy('name')])->orderBy('id')->get(),
            'users' => User::with('role')->orderBy('name')->get(['id', 'name', 'role_id']),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $role->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('success', 'Đã cập nhật vai trò '.$role->name.'.');
    }

    public function assign(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        if ((int) $data['user_id'] === $request->user()->id) {
            return back()->with('error', 'Không thể tự đổi vai trò của chính mình.');
        }

        $user = User::findOrFail($data['user_id']);
        $user->update(['role_id' => $data['role_id']]);

        return back()->with('success', "Đã gán {$user->name} vào vai trò ".$user->role->name.'.');
    }
}
