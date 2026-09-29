<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint aktivasi token untuk aplikasi siswa (Flutter).
 *
 * Implementasi lengkap dikerjakan pada tahap "API aktivasi untuk Flutter".
 * Saat ini hanya stub agar routing dapat di-resolve.
 */
class ActivationController extends Controller
{
    public function verify(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Endpoint verifikasi token belum diimplementasikan.',
        ], 501);
    }

    public function complete(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Endpoint penyelesaian sesi belum diimplementasikan.',
        ], 501);
    }
}
