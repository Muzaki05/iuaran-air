<header class="app-topbar">

    <div class="app-topbar__inner">

        <div>

            <h1 class="app-topbar__title">
                @yield('title', 'Dashboard')
            </h1>

            <p class="app-topbar__subtitle">
                @yield('subtitle', 'Sistem Informasi Penagihan dan Pembayaran Iuran Air Desa Cibuntu')
            </p>

        </div>

        <div class="app-topbar__user">

            <span>
                Selamat datang,
                <b>{{ Auth::user()->name }}</b>
            </span>

            <img
                src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name) }}"
                class="app-topbar__avatar">

        </div>

    </div>

</header>