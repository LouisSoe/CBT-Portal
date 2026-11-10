<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolAdmin\StoreTeacherRequest;
use App\Http\Requests\SchoolAdmin\UpdateTeacherRequest;
use App\Models\User;
use App\Services\SchoolTeacherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function __construct(
        private readonly SchoolTeacherService $teacherService,
    ) {}

    public function index(Request $request): View
    {
        $admin = $request->user();
        $filters = $request->only(['status', 'search']);
        $teachers = $this->teacherService->teachersFor($admin, $filters);

        return view('school.teachers.index', [
            'school' => $admin->school,
            'teachers' => $teachers,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        return view('school.teachers.create', [
            'school' => $request->user()->school,
        ]);
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $teacher = $this->teacherService->createTeacher($request->validated(), $request->user());

        return redirect()
            ->route('school.teachers.index')
            ->with('success', "Akun guru \"{$teacher->full_name}\" (@{$teacher->username}) berhasil didaftarkan.");
    }

    public function edit(Request $request, User $teacher): View
    {
        $this->teacherService->assertOwnedBySchool($request->user(), $teacher);

        return view('school.teachers.edit', [
            'school' => $request->user()->school,
            'teacher' => $teacher,
        ]);
    }

    public function update(UpdateTeacherRequest $request, User $teacher): RedirectResponse
    {
        $this->teacherService->updateTeacher($teacher, $request->validated(), $request->user());

        return redirect()
            ->route('school.teachers.index')
            ->with('success', "Data guru \"{$teacher->full_name}\" berhasil diperbarui.");
    }

    public function toggle(Request $request, User $teacher): RedirectResponse
    {
        $newStatus = $teacher->status === 'active' ? 'inactive' : 'active';
        $this->teacherService->toggleTeacherStatus($teacher, $request->user(), $newStatus);

        $pesan = $newStatus === 'active' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun guru \"{$teacher->full_name}\" berhasil {$pesan}.");
    }

    public function activate(Request $request, User $teacher): RedirectResponse
    {
        $this->teacherService->toggleTeacherStatus($teacher, $request->user(), 'active');

        return back()->with('success', "Akun guru \"{$teacher->full_name}\" berhasil diaktifkan.");
    }

    public function deactivate(Request $request, User $teacher): RedirectResponse
    {
        $this->teacherService->toggleTeacherStatus($teacher, $request->user(), 'inactive');

        return back()->with('success', "Akun guru \"{$teacher->full_name}\" berhasil dinonaktifkan.");
    }
}
