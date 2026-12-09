<header class="app-topbar">

    <div class="app-topbar__inner">

        <button type="button" class="app-topbar__menu" id="sidebar-toggle" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>

        <div class="app-topbar__heading">

            <h1 class="app-topbar__title">
                @yield('title', 'Dashboard')
            </h1>

            <p class="app-topbar__subtitle">
                @yield('subtitle', 'Sistem Informasi Penagihan dan Pembayaran Iuran Air Desa Cibuntu')
            </p>

        </div>

        <div class="app-topbar__user">

            <span class="app-topbar__greeting">
                Selamat datang,
                <b>{{ Auth::user()->name }}</b>
            </span>

            <img
                src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name) }}"
                class="app-topbar__avatar">

        </div>

    </div>

</header>