<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteActivationRequest;
use App\Http\Requests\VerifyActivationRequest;
use App\Services\ActivationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Endpoint aktivasi token untuk aplikasi siswa (Flutter).
 *
 * Alur yang disepakati:
 *   1. Siswa memasukkan token + namanya di Flutter.
 *   2. Flutter memanggil POST /api/activation/verify.
 *   3. Server mengembalikan redirect_url (URL ujian aktif milik guru).
 *   4. Flutter menampilkan halaman perantara Plan B: tombol "Buka Ujian"
 *      dan "Saya Sudah Selesai".
 *   5. Tombol selesai memanggil POST /api/activation/complete.
 *
 * Catatan: endpoint heartbeat sengaja belum diimplementasikan, menunggu
 * rancangan sisi Flutter.
 */
class ActivationController extends Controller
{
    public function __construct(
        private readonly ActivationService $activationService,
    ) {}

    /**
     * Verifikasi token dan kembalikan URL ujian tujuan.
     */
    public function verify(VerifyActivationRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $result = $this->activationService->verify(
                $data['token'],
                $data['student_name'],
                $request->ip(),
                $request->userAgent(),
                $data['device_id'] ?? null,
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

    /**
     * Tandai sesi siswa selesai.
     */
    public function complete(CompleteActivationRequest $request): JsonResponse
    {
        $session = $this->activationService->complete((int) $request->validated('session_id'));

        return response()->json([
            'success' => true,
            'message' => 'Sesi ujian ditandai selesai.',
            'data' => [
                'session_id' => $session->id,
                'status' => $session->status,
                'completed_at' => $session->completed_at?->toIso8601String(),
                'duration_seconds' => $session->durationInSeconds(),
            ],
        ]);
    }
}
