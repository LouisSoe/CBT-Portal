<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ValidateExamTokenRequest;
use App\Services\ExamTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Controller API publik untuk validasi token ujian dari aplikasi siswa (Flutter / Kiosk).
 *
 * Mendukung validasi:
 * 1. Token Pelanggaran (Violation Token): rotasi 5 menit setelah digunakan.
 * 2. Token Keluar (Exit Token): untuk alur keluar mode ujian terkunci.
 */
class ExamTokenController extends Controller
{
    public function __construct(
        private readonly ExamTokenService $examTokenService,
    ) {}

    /**
     * Endpoint validasi untuk token pelanggaran (violation) atau token keluar (exit).
     */
    public function validateToken(ValidateExamTokenRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $result = $this->examTokenService->validateToken(
                $data['token'],
                $data['type'],
                [
                    'student_name' => $data['student_name'] ?? null,
                    'device_id' => $data['device_id'] ?? null,
                    'exam_url_id' => $data['exam_url_id'] ?? null,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]
            );
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $result,
        ]);
    }
}
