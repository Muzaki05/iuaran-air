<x-guest-layout>

<div class="auth-card">

    <h2 class="auth-title">
        MASUK
    </h2>

    <p class="auth-subtitle">
        Sistem Iuran Air Desa Cibuntu
    </p>

    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf

        <div>
            <div class="auth-input-group">
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="Email"
                    class="auth-input">

                <svg xmlns="http://www.w3.org/2000/svg" class="auth-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="auth-input-group">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    placeholder="Kata Sandi"
                    class="auth-input">

                <button type="button" onclick="togglePassword()" class="auth-toggle-btn" aria-label="Lihat kata sandi">
                    <svg xmlns="http://www.w3.org/2000/svg" class="auth-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />

            <div class="auth-link-row">
                <a href="{{ route('password.request') }}" class="auth-link">
                    Lupa <span class="font-bold">Sandi?</span>
                </a>
            </div>
        </div>

        <label class="auth-checkbox">
            <input
                type="checkbox"
                name="remember">
            Ingat Saya
        </label>

        <button type="submit" class="auth-button">
            Masuk
        </button>

        <div class="auth-footer">
            <span>Akun warga dibuat oleh admin. Hubungi admin untuk mendapatkan akses.</span>
        </div>

    </form>

</div>

</x-guest-layout>