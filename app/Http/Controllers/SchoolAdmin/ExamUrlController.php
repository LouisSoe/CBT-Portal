<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolAdmin\ExamUrlRequest;
use App\Models\ExamUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamUrlController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();
        $examUrls = ExamUrl::query()
            ->where('school_id', $admin->school_id)
            ->with('user')
            ->latest('id')
            ->paginate(15);

        return view('school.exam-urls.index', [
            'school' => $admin->school,
            'examUrls' => $examUrls,
        ]);
    }

    public function create(Request $request): View
    {
        return view('school.exam-urls.create', [
            'school' => $request->user()->school,
        ]);
    }

    public function store(ExamUrlRequest $request): RedirectResponse
    {
        $admin = $request->user();

        ExamUrl::create([
            'user_id' => $admin->id,
            'school_id' => $admin->school_id,
            'exam_name' => $request->input('exam_name'),
            'url' => $request->input('url'),
            'notes' => $request->input('notes'),
            'max_violations' => $request->input('max_violations'),
            'is_active' => true,
        ]);

        return redirect()
            ->route('school.exam-urls.index')
            ->with('success', 'URL ujian sekolah berhasil ditambahkan ke bank soal.');
    }

    public function edit(Request $request, ExamUrl $examUrl): View
    {
        $this->assertOwnedBySchool($request->user(), $examUrl);

        return view('school.exam-urls.edit', [
            'school' => $request->user()->school,
            'examUrl' => $examUrl,
        ]);
    }

    public function update(ExamUrlRequest $request, ExamUrl $examUrl): RedirectResponse
    {
        $this->assertOwnedBySchool($request->user(), $examUrl);

        $examUrl->update([
            'exam_name' => $request->input('exam_name'),
            'url' => $request->input('url'),
            'notes' => $request->input('notes'),
            'max_violations' => $request->input('max_violations'),
        ]);

        return redirect()
            ->route('school.exam-urls.index')
            ->with('success', 'URL ujian berhasil diperbarui.');
    }

    public function destroy(Request $request, ExamUrl $examUrl): RedirectResponse
    {
        $this->assertOwnedBySchool($request->user(), $examUrl);

        $examUrl->delete();

        return redirect()
            ->route('school.exam-urls.index')
            ->with('success', 'URL ujian berhasil dihapus dari bank soal sekolah.');
    }

    private function assertOwnedBySchool($user, ExamUrl $examUrl): void
    {
        if ($examUrl->school_id !== $user->school_id) {
            abort(403, 'Anda tidak memiliki hak akses terhadap URL ujian ini.');
        }
    }
}
