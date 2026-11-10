<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') &middot; {{ config('app.name') }}</title>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
<div class="d-flex vh-100 overflow-hidden" style="background-color: #F8F9FA;">

    {{-- Header mobile --}}
    <div class="d-lg-none fixed-top bg-white border-bottom p-3 d-flex justify-content-between align-items-center z-3">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold text-white"
                 style="width: 34px; height: 34px; background-color: #255AF5;">C</div>
            <span class="fw-bold text-dark">CBT Portal</span>
        </div>
        <button class="btn btn-light" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
            <i class="bi bi-list fs-4"></i>
        </button>
    </div>

    @include('partials.sidebar')

    {{-- Konten utama --}}
    <div class="flex-grow-1 overflow-auto">
        <div class="d-lg-none" style="height: 70px;"></div>

        <div class="container-fluid px-3 px-md-4 py-4">
            @include('partials.flash')

            @yield('content')
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
