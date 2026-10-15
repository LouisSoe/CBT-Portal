<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherRequest;
use App\Models\User;
use App\Services\AdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AdminService $adminService,
    ) {}

    public function index(Request $request): View
    {
        $users = $this->adminService->usersFor($request->only(['role', 'status', 'search']));

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $request->only(['role', 'status', 'search']),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $user = $this->adminService->createTeacher($request->validated(), $request->user());

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun \"{$user->full_name}\" (@{$user->username}) berhasil ditambahkan.");
    }

    public function edit(User $guru): View
    {
        return view('admin.users.edit', [
            'user' => $guru,
        ]);
    }

    public function update(UpdateTeacherRequest $request, User $guru): RedirectResponse
    {
        $this->adminService->updateTeacher($guru, $request->validated(), $request->user());

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Data akun \"{$guru->full_name}\" berhasil diperbarui.");
    }

    public function activate(Request $request, User $guru): RedirectResponse
    {
        $this->adminService->toggleTeacherStatus($guru, $request->user(), 'active');

        return back()->with('success', "Akun \"{$guru->full_name}\" berhasil diaktifkan.");
    }

    public function deactivate(Request $request, User $guru): RedirectResponse
    {
        $this->adminService->toggleTeacherStatus($guru, $request->user(), 'inactive');

        return back()->with('success', "Akun \"{$guru->full_name}\" berhasil dinonaktifkan.");
    }
}
