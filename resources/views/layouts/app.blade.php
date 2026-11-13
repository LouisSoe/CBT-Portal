<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') &middot; {{ config('app.name') }}</title>

    <script>
        // Hindari layout shift (flicker) dengan membaca status tersimpan sebelum DOM render
        if (localStorage.getItem('cbt_sidebar_collapsed') === 'true') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
    <style>
        .cbt-sidebar {
            width: 260px;
            min-width: 260px;
            flex-shrink: 0;
            z-index: 1045;
        }

        @media (min-width: 992px) {
            .cbt-sidebar {
                transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            }
            html.sidebar-collapsed .cbt-sidebar,
            body.sidebar-collapsed .cbt-sidebar {
                margin-left: -260px !important;
            }
        }

        .sidebar-toggle-btn {
            transition: all 0.15s ease-in-out;
            cursor: pointer;
        }
        .sidebar-toggle-btn:hover {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }
        .sidebar-toggle-btn:active {
            transform: scale(0.96);
        }
    </style>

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
        <button class="btn btn-light sidebar-toggle-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" title="Buka Menu">
            <i class="bi bi-list fs-4"></i>
        </button>
    </div>

    @include('partials.sidebar')

    {{-- Konten utama --}}
    <div class="flex-grow-1 overflow-auto d-flex flex-column" id="mainContentArea">
        <div class="d-lg-none" style="height: 70px;"></div>

        {{-- Topbar Desktop dengan Toggle Sidebar --}}
        <div class="d-none d-lg-flex align-items-center justify-content-between bg-white border-bottom px-4 py-2.5 flex-shrink-0" style="min-height: 56px;">
            <div class="d-flex align-items-center gap-3">
                <button type="button"
                        class="btn btn-sm btn-light border text-secondary px-2.5 py-1.5 rounded-3 d-flex align-items-center gap-2 sidebar-toggle-btn"
                        id="desktopSidebarToggle"
                        title="Buka / Sembunyikan Sidebar (Ctrl+B)"
                        aria-label="Buka / Sembunyikan Sidebar">
                    <i class="bi bi-layout-sidebar-inset fs-5 sidebar-toggle-icon"></i>
                    <span class="small fw-semibold d-none d-sm-inline">Menu</span>
                </button>

                <div class="vr my-1 text-muted opacity-25"></div>

                <div class="d-flex align-items-center gap-2 small text-muted">
                    <span class="fw-semibold text-dark">@yield('title', 'Dashboard')</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @php
                    $currentUser = auth()->user();
                @endphp
                @if ($currentUser)
                    <div class="d-flex align-items-center gap-2 py-1 px-2.5 rounded-3 bg-light border small text-secondary">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="fw-semibold text-dark">{{ $currentUser->full_name ?? $currentUser->username }}</span>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-2" style="font-size: .7rem;">
                            {{ $currentUser->isSchoolAdmin() ? 'Admin Sekolah' : ($currentUser->isAdmin() ? 'Super Admin' : 'Guru') }}
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <div class="container-fluid px-3 px-md-4 py-4 flex-grow-1">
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

    // Kontrol Toggle Sidebar (Desktop & Mobile)
    document.addEventListener('DOMContentLoaded', function () {
        const sidebarMenu = document.getElementById('sidebarMenu');
        const toggleBtns = document.querySelectorAll('.sidebar-toggle-btn');

        function syncSidebarUI() {
            const isCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
            document.querySelectorAll('.sidebar-toggle-icon').forEach(icon => {
                if (isCollapsed) {
                    icon.classList.remove('bi-layout-sidebar-inset');
                    icon.classList.add('bi-layout-sidebar');
                } else {
                    icon.classList.remove('bi-layout-sidebar');
                    icon.classList.add('bi-layout-sidebar-inset');
                }
            });
            document.querySelectorAll('.sidebar-toggle-btn').forEach(btn => {
                btn.setAttribute('title', isCollapsed ? 'Tampilkan Sidebar (Ctrl+B)' : 'Sembunyikan Sidebar (Ctrl+B)');
                btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            });
        }

        function toggleSidebar() {
            if (window.innerWidth < 992) {
                if (sidebarMenu && window.bootstrap?.Offcanvas) {
                    const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(sidebarMenu);
                    bsOffcanvas.toggle();
                }
            } else {
                const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                document.body.classList.toggle('sidebar-collapsed', isCollapsed);
                localStorage.setItem('cbt_sidebar_collapsed', isCollapsed ? 'true' : 'false');
                syncSidebarUI();
            }
        }

        toggleBtns.forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                toggleSidebar();
            });
        });

        if (document.documentElement.classList.contains('sidebar-collapsed')) {
            document.body.classList.add('sidebar-collapsed');
        }
        syncSidebarUI();

        // Keyboard Shortcut: Ctrl + B / Cmd + B
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                const activeTag = document.activeElement ? document.activeElement.tagName.toLowerCase() : '';
                if (activeTag !== 'input' && activeTag !== 'textarea') {
                    e.preventDefault();
                    toggleSidebar();
                }
            }
        });
    });
</script>

@stack('scripts')
</body>
</html>
