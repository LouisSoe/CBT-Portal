<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Masuk') &middot; {{ config('app.name') }}</title>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="min-vh-100 d-flex align-items-center" style="background-color: #F4F7FE;">
        <div class="container-fluid px-0">
            <div class="row g-0 min-vh-100">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
