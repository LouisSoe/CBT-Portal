<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExamUrlRequest;
use App\Models\ExamUrl;
use App\Services\ExamUrlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExamUrlController extends Controller
{
    public function __construct(
        private readonly ExamUrlService $examUrlService,
    ) {}

    public function index(): View
    {
        $user = auth()->user();

        return view('exam-urls.index', [
            'examUrls' => $this->examUrlService->listFor($user),
            'activeExamUrl' => $this->examUrlService->activeFor($user),
        ]);
    }

    public function store(ExamUrlRequest $request): RedirectResponse
    {
        $examUrl = $this->examUrlService->create(auth()->user(), $request->validated());

        return redirect()
            ->route('exam-urls.index')
            ->with('success', "URL ujian \"{$examUrl->exam_name}\" berhasil ditambahkan.");
    }

    public function update(ExamUrlRequest $request, ExamUrl $examUrl): RedirectResponse
    {
        $this->examUrlService->update(auth()->user(), $examUrl, $request->validated());

        return redirect()
            ->route('exam-urls.index')
            ->with('success', "URL ujian \"{$examUrl->exam_name}\" berhasil diperbarui.");
    }

    public function destroy(ExamUrl $examUrl): RedirectResponse
    {
        $this->examUrlService->delete(auth()->user(), $examUrl);

        return redirect()
            ->route('exam-urls.index')
            ->with('success', 'URL ujian berhasil dihapus.');
    }

    /**
     * Tetapkan sebagai URL aktif.
     *
     * Siswa yang sudah masuk ujian tidak ter-redirect otomatis; mereka harus
     * memasukkan token ulang untuk mengambil URL terbaru.
     */
    public function activate(ExamUrl $examUrl): RedirectResponse
    {
        $this->examUrlService->activate(auth()->user(), $examUrl);

        return redirect()
            ->route('exam-urls.index')
            ->with('success', "URL ujian \"{$examUrl->exam_name}\" kini aktif. Siswa yang belum masuk akan diarahkan ke sini; siswa yang sedang ujian tetap di URL lamanya.")
            ->with('info', 'Siswa yang sudah mengerjakan harus memasukkan token ulang untuk pindah ke URL ini.');
    }

    /**
     * Lepas URL aktif tanpa menghapusnya.
     */
    public function deactivate(): RedirectResponse
    {
        $this->examUrlService->deactivate(auth()->user());

        return redirect()
            ->route('exam-urls.index')
            ->with('success', 'URL ujian aktif telah dilepas.');
    }
}
