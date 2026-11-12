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
<div class="d-flex vh-100 overflow-hidden" style="background-color: #f8fafc;">

    {{-- Header mobile --}}
    <div class="d-lg-none fixed-top bg-white border-bottom p-3 d-flex justify-content-between align-items-center z-3">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold text-white"
                 style="width: 34px; height: 34px; background-color: #0f172a;">C</div>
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

{{-- Toast Feedback Salin Kode --}}
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
    <div id="cbtCopyToast" class="toast align-items-center text-bg-success border-0 rounded-3 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2 py-3 px-3">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <span class="fw-semibold" id="cbtCopyToastMessage">Kode berhasil disalin!</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
        </div>
    </div>
</div>

<script>
    // Fungsi Salin Teks Global yang tangguh untuk semua perangkat & browser
    window.copyText = function(text, btn) {
        if (!text) return;

        const showSuccess = () => {
            if (btn) {
                const originalContent = btn.dataset.originalContent || btn.innerHTML;
                btn.dataset.originalContent = originalContent;
                btn.innerHTML = '<i class="bi bi-check2-circle me-1 text-success"></i> <span class="fw-bold text-success">Tersalin!</span>';
                setTimeout(() => {
                    btn.innerHTML = originalContent;
                }, 2200);
            }

            const toastEl = document.getElementById('cbtCopyToast');
            if (toastEl && window.bootstrap?.Toast) {
                const toastMsg = document.getElementById('cbtCopyToastMessage');
                if (toastMsg) {
                    toastMsg.textContent = 'Kode "' + text.substring(0, 16) + (text.length > 16 ? '...' : '') + '" berhasil disalin!';
                }
                const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2500 });
                toast.show();
            }
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text)
                .then(showSuccess)
                .catch(() => fallbackCopyText(text, showSuccess));
        } else {
            fallbackCopyText(text, showSuccess);
        }
    };

    function fallbackCopyText(text, callback) {
        try {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";
            textArea.style.left = "-999999px";
            textArea.style.top = "-999999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            const successful = document.execCommand('copy');
            document.body.removeChild(textArea);
            if (successful && callback) {
                callback();
            } else {
                prompt('Silakan salin kode berikut secara manual (Ctrl+C):', text);
            }
        } catch (err) {
            prompt('Silakan salin kode berikut secara manual (Ctrl+C):', text);
        }
    }
</script>

@stack('scripts')
</body>
</html>
