<aside class="app-sidebar" id="app-sidebar">

    <!-- 1. Header / Brand Logo -->
    <div class="app-sidebar__brand">
        <img src="{{ asset('assets/images/logo1.png') }}" class="app-sidebar__logo" alt="Logo">
        <div>
            <h1 class="app-sidebar__title">SI Iuran Air</h1>
            <p class="app-sidebar__subtitle">Desa Cibuntu</p>
        </div>
    </div>

    @php
        $role = strtolower((string) (auth()->user()?->role ?? ''));
        $isWargaNav = $role === 'warga';
        $isAdminNav = $role === 'admin';
    @endphp

    <!-- 2. Navigation Menu -->
    <nav class="app-sidebar__nav">
        <a href="{{ route('dashboard') }}" class="app-sidebar__link @if(request()->routeIs('dashboard')) app-sidebar__link--active @endif">
            <i class="fa-solid fa-house"></i>
            <span>Dashboard</span>
        </a>

        @if ($isWargaNav)
            {{-- Menu khusus Warga --}}
            @if (\Illuminate\Support\Facades\Route::has('tagihan.warga'))
                <a href="{{ route('tagihan.warga') }}" class="app-sidebar__link @if(request()->routeIs('tagihan.*')) app-sidebar__link--active @endif">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Tagihan Saya</span>
                </a>
            @elseif (\Illuminate\Support\Facades\Route::has('tagihan.index'))
                <a href="{{ route('tagihan.index') }}" class="app-sidebar__link @if(request()->routeIs('tagihan.*')) app-sidebar__link--active @endif">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Data Tagihan</span>
                </a>
            @endif

            @if (\Illuminate\Support\Facades\Route::has('pembayaran.riwayat'))
                <a href="{{ route('pembayaran.riwayat') }}" class="app-sidebar__link @if(request()->routeIs('pembayaran.*')) app-sidebar__link--active @endif">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Riwayat Pembayaran</span>
                </a>
            @elseif (\Illuminate\Support\Facades\Route::has('pembayaran.index'))
                <a href="{{ route('pembayaran.index') }}" class="app-sidebar__link @if(request()->routeIs('pembayaran.*')) app-sidebar__link--active @endif">
                    <i class="fa-solid fa-credit-card"></i>
                    <span>Pembayaran</span>
                </a>
            @endif
        @else
            {{-- Menu Admin & Petugas --}}
            <a href="{{ route('warga.index') }}" class="app-sidebar__link @if(request()->routeIs('warga.*')) app-sidebar__link--active @endif">
                <i class="fa-solid fa-users"></i>
                <span>Data Warga</span>
            </a>

            <!-- TAUTAN DATA TAGIHAN DIUBAH DI SINI -->
            <a href="{{ route('tagihan.index') }}" class="app-sidebar__link @if(request()->routeIs('tagihan.*')) app-sidebar__link--active @endif">
                <i class="fa-solid fa-file-invoice"></i>
                <span>Data Tagihan</span>
            </a>

            <a href="{{ route('pembayaran.index') }}" class="app-sidebar__link @if(request()->routeIs('pembayaran.*')) app-sidebar__link--active @endif">
                <i class="fa-solid fa-credit-card"></i>
                <span>Pembayaran</span>
            </a>

            @if ($isAdminNav)
                <!-- MENU LAPORAN YANG SUDAH DITAMBAHKAN RUTE -->
                <a href="{{ route('laporan.index') }}" class="app-sidebar__link @if(request()->routeIs('laporan.*')) app-sidebar__link--active @endif">
                    <i class="fa-solid fa-chart-column"></i>
                    <span>Laporan</span>
                </a>

                <a href="{{ route('pengaturan.index') }}" class="app-sidebar__link @if(request()->routeIs('pengaturan.*')) app-sidebar__link--active @endif">
                    <i class="fa-solid fa-gear"></i>
                    <span>Pengaturan</span>
                </a>
            @endif
        @endif
    </nav>

    <!-- 3. DEKORASI GAMBAR AIR -->
    <img src="{{ asset('assets/images/gambar-air.png') }}" class="app-sidebar__water-bg" alt="Water Splash">

    <!-- 4. Footer & Logout -->
    <div class="app-sidebar__footer">
        <form method="POST" action="{{ route('logout') }}" style="margin: 0; width: 100%;">
            @csrf
            <button type="submit" class="app-sidebar__logout" style="width: 100%;">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>

</aside>