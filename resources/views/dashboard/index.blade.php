@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-4">
        <h1 class="fw-bold text-midnight fs-3 mb-1">Halo, {{ $user->full_name }}.</h1>
        <p class="text-secondary mb-0">Ringkasan token dan ujian Anda akan tampil di sini.</p>
    </div>

    <div class="card border-0 rounded-4 p-5 shadow-sm-custom bg-white text-center">
        <i class="bi bi-cone-striped text-warning fs-1"></i>
        <h5 class="fw-bold text-dark mt-3 mb-1">Dashboard sedang disiapkan</h5>
        <p class="text-secondary mb-0">
            Ringkasan token, URL ujian aktif, dan aktivitas terbaru akan tersedia pada tahap berikutnya.
        </p>
    </div>
@endsection
