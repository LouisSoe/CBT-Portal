@php
    /** @var \App\Models\User $currentUser */
    $currentUser = auth()->user();

    // Struktur menu: untuk Admin hanya menu admin, untuk School Admin menu sekolah, untuk Guru menu operasional guru
    if ($currentUser?->isAdmin()) {
        $portalTitle = 'Portal Admin';
        $menu = [
            'BERANDA' => [
                ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2'],
                ['route' => 'admin.users.index', 'label' => 'Kelola User', 'icon' => 'bi-people'],
                ['route' => 'admin.subscriptions.index', 'label' => 'Semua Token', 'icon' => 'bi-receipt'],
                ['route' => 'admin.plans.index', 'label' => 'Kelola Paket', 'icon' => 'bi-box-seam'],
                ['route' => 'admin.campaigns.index', 'label' => 'Kampanye Promo', 'icon' => 'bi-megaphone'],
            ],
        ];
    } elseif ($currentUser?->isSchoolAdmin()) {
        $portalTitle = 'Portal Sekolah';
        $menu = [
            'BERANDA' => [
                ['route' => 'school.dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2'],
            ],
            'MANAJEMEN' => [
                ['route' => 'school.teachers.index', 'label' => 'Kelola Guru', 'icon' => 'bi-people'],
                ['route' => 'school.exam-urls.index', 'label' => 'Bank URL Ujian', 'icon' => 'bi-link-45deg'],
                ['route' => 'school.schedules.index', 'label' => 'Jadwal Ujian', 'icon' => 'bi-calendar3'],
            ],
            'TOKEN & LANGGANAN' => [
                ['route' => 'school.subscriptions.index', 'label' => 'Token Guru', 'icon' => 'bi-ticket-perforated'],
                ['route' => 'school.subscriptions.plans', 'label' => 'Beli Token', 'icon' => 'bi-cart-plus'],
            ],
            'MONITORING' => [
                ['route' => 'school.monitoring.index', 'label' => 'Monitoring Ujian', 'icon' => 'bi-activity'],
            ],
        ];
    } else {
        $portalTitle = 'Portal Guru';
        $menu = [
            'BERANDA' => [
                ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-grid'],
            ],
            'UJIAN' => [
                ['route' => 'schedules.index', 'label' => 'Jadwal Ujian', 'icon' => 'bi-calendar3'],
                ['route' => 'exam-urls.index', 'label' => 'Daftar URL Ujian', 'icon' => 'bi-link-45deg'],
                ['route' => 'monitoring.index', 'label' => 'Monitoring Ujian', 'icon' => 'bi-activity'],
            ],
            'LANGGANAN' => [
                ['route' => 'subscriptions.index', 'label' => 'Token Saya', 'icon' => 'bi-ticket-perforated'],
                ['route' => 'plans.index', 'label' => 'Beli Token', 'icon' => 'bi-cart-plus'],
            ],
            'LAINNYA' => [
                ['route' => 'activity-logs.index', 'label' => 'Log Aktivitas', 'icon' => 'bi-clock-history'],
            ],
        ];
    }
@endphp

<div class="offcanvas-lg offcanvas-start bg-white border-end d-flex flex-column cbt-sidebar"
     tabindex="-1" id="sidebarMenu">

    {{-- Brand & Toggle / Close --}}
    <div class="p-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-shrink-0">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0"
                 style="width: 38px; height: 38px; background-color: #0f172a;">C</div>
            <div class="lh-sm">
                <div class="fw-bold text-dark">CBT Edupongo</div>
                <div class="text-muted" style="font-size: .75rem;">{{ $portalTitle }}</div>
            </div>
        </div>

        {{-- Tombol Toggle Sembunyikan di Desktop --}}
        <button type="button"
                class="btn btn-sm btn-light border-0 text-muted p-1 d-none d-lg-flex align-items-center justify-content-center sidebar-toggle-btn rounded-2"
                title="Sembunyikan Sidebar (Ctrl+B)"
                aria-label="Sembunyikan Sidebar"
                style="width: 32px; height: 32px;">
            <i class="bi bi-layout-sidebar-inset fs-5"></i>
        </button>

        {{-- Tombol Tutup di Mobile Offcanvas --}}
        <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Tutup"></button>
    </div>

    {{-- Navigasi --}}
    <div class="flex-grow-1 overflow-auto p-3">
        @foreach ($menu as $section => $items)
            <div class="text-muted small fw-bold mb-2 mt-3" style="font-size: .75rem; letter-spacing: 1px;">
                {{ $section }}
            </div>

            @foreach ($items as $item)
                @php
                    $isActive = request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*');
                    if (! $isActive && str_ends_with($item['route'], '.index')) {
                        $prefix = \Illuminate\Support\Str::beforeLast($item['route'], '.index');
                        $isActive = request()->routeIs($prefix.'.*');
                    }
                @endphp

                <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}"
                   class="nav-link-custom mb-1 {{ $isActive ? 'active' : '' }}"
                   @if (! Route::has($item['route'])) aria-disabled="true" data-belum-tersedia="1" @endif>
                    <i class="bi {{ $item['icon'] }} fs-5"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        @endforeach
    </div>

    {{-- Profil & logout --}}
    <div class="p-3 border-top mt-auto">
        <div class="d-flex align-items-center justify-content-between p-2 rounded">
            <div class="d-flex align-items-center gap-2 overflow-hidden">
                <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 40px; height: 40px; background-color: #0B1437;">
                    {{ strtoupper(substr($currentUser->full_name ?? 'G', 0, 1)) }}
                </div>
                <div class="lh-sm overflow-hidden">
                    <span class="d-block fw-bold text-dark text-truncate" style="font-size: .875rem;">
                        {{ $currentUser->full_name ?? '-' }}
                    </span>
                    <span class="text-muted text-uppercase" style="font-size: .7rem;">
                        {{ $currentUser?->isSchoolAdmin() ? 'Admin Sekolah' : ($currentUser?->isAdmin() ? 'Super Admin' : ($currentUser?->role ?? '-')) }}
                    </span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-link text-muted p-0" title="Keluar">
                    <i class="bi bi-box-arrow-right fs-5"></i>
                </button>
            </form>
        </div>
    </div>
</div>
