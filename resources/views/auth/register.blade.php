<x-guest-layout>

<div class="w-full max-w-[380px] md:max-w-[400px]
           rounded-[24px] md:rounded-[28px]
           border border-white/20
           bg-gradient-to-br from-[#2a363b]/85 to-[#3b4728]/80
           backdrop-blur-xl
           shadow-2xl
           px-6 py-5 md:px-7 md:py-6">

    <!-- Judul Kartu Register -->
    <h2 class="text-center text-xl md:text-2xl font-extrabold tracking-wider text-white">
        DAFTAR
    </h2>

    <p class="mt-0.5 text-center text-[11px] md:text-xs text-white/80">
        Buat akun baru untuk mulai menggunakan SIPADA
    </p>

    <form method="POST" action="{{ route('register') }}" class="mt-4 space-y-2.5">
        @csrf

        {{-- Input Nama Lengkap --}}
        <div>
            <div class="relative flex items-center">
                <div class="absolute left-3 text-white/70">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    placeholder="Nama Lengkap"
                    class="w-full pl-9 pr-3 py-1.5 md:py-2 bg-black/20 text-xs text-white placeholder:text-white/60 rounded-lg border border-white/30 focus:border-white focus:outline-none focus:ring-0 transition-colors">
            </div>
            @error('name')
                <small class="block text-red-300 text-[10px] mt-0.5">{{ $message }}</small>
            @enderror
        </div>

        {{-- Input Email --}}
        <div>
            <div class="relative flex items-center">
                <div class="absolute left-3 text-white/70">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="Email"
                    class="w-full pl-9 pr-3 py-1.5 md:py-2 bg-black/20 text-xs text-white placeholder:text-white/60 rounded-lg border border-white/30 focus:border-white focus:outline-none focus:ring-0 transition-colors">
            </div>
            @error('email')
                <small class="block text-red-300 text-[10px] mt-0.5">{{ $message }}</small>
            @enderror
        </div>

        {{-- Input Nomor HP --}}
        <div>
            <div class="relative flex items-center">
                <div class="absolute left-3 text-white/70">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                </div>
                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    value="{{ old('phone') }}"
                    required
                    placeholder="Nomor HP"
                    class="w-full pl-9 pr-3 py-1.5 md:py-2 bg-black/20 text-xs text-white placeholder:text-white/60 rounded-lg border border-white/30 focus:border-white focus:outline-none focus:ring-0 transition-colors">
            </div>
            @error('phone')
                <small class="block text-red-300 text-[10px] mt-0.5">{{ $message }}</small>
            @enderror
        </div>

        {{-- Input Kata Sandi --}}
        <div>
            <div class="relative flex items-center">
                <div class="absolute left-3 text-white/70">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    placeholder="Kata Sandi"
                    class="w-full pl-9 pr-8 py-1.5 md:py-2 bg-black/20 text-xs text-white placeholder:text-white/60 rounded-lg border border-white/30 focus:border-white focus:outline-none focus:ring-0 transition-colors">
                
                <button type="button" onclick="togglePassword('password')" class="absolute right-2.5 text-white/70 focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <small class="block text-red-300 text-[10px] mt-0.5">{{ $message }}</small>
            @enderror
        </div>

        {{-- Input Konfirmasi Kata Sandi --}}
        <div>
            <div class="relative flex items-center">
                <div class="absolute left-3 text-white/70">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    placeholder="Konfirmasi Kata Sandi"
                    class="w-full pl-9 pr-8 py-1.5 md:py-2 bg-black/20 text-xs text-white placeholder:text-white/60 rounded-lg border border-white/30 focus:border-white focus:outline-none focus:ring-0 transition-colors">
                
                <button type="button" onclick="togglePassword('password_confirmation')" class="absolute right-2.5 text-white/70 focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Checkbox Persetujuan -->
        <div class="pt-0.5">
            <label class="flex items-start gap-1.5 text-[10px] md:text-[11px] text-white/90 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="terms"
                    required
                    class="mt-0.5 w-3 h-3 rounded bg-transparent border-white/50 text-[#00b4d8] focus:ring-0 focus:ring-offset-0 cursor-pointer">
                <span>
                    Saya setuju dengan <a href="#" class="font-bold text-[#00b4d8] hover:underline">Syarat & Ketentuan</a> dan <a href="#" class="font-bold text-[#00b4d8] hover:underline">Kebijakan Privasi</a>
                </span>
            </label>
        </div>

        <!-- Tombol Daftar -->
        <button
            type="submit"
            class="w-full rounded-lg bg-[#00a8cc] hover:bg-[#008cae] active:scale-[0.98] py-2 text-xs font-bold text-white transition-all shadow-md mt-2">
            Daftar
        </button>

        <!-- Footer Masuk -->
        <div class="text-center text-[11px] md:text-xs pt-1">
            <span class="text-white/80">Sudah punya akun? </span>
            <a href="{{ route('login') }}" class="font-bold text-[#00b4d8] hover:underline">
                Masuk
            </a>
        </div>

    </form>

</div>

<script>
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
    } else {
        input.type = "password";
    }
}
</script>

</x-guest-layout>