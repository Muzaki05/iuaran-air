<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPADA - Desa Cibuntu</title>
    @vite(['resources/css/app.css','resources/css/login.css','resources/js/app.js'])
</head>
<!-- Perhatikan class di body ini. Kita pakai min-h-full, bg-cover, dan bg-center -->
<body class="min-h-full bg-black antialiased bg-cover bg-center bg-no-repeat relative"
      style="background-image: url('{{ asset('assets/images/bg-login.png') }}');">

    {{-- Overlay Gelap Langsung Di Sini --}}
    <div class="absolute inset-0 bg-black/40 z-0"></div>

    {{-- Konten Utama (Header & Login Card) --}}
    <div class="relative z-10 min-h-screen flex flex-col justify-between p-6 md:p-10">

        {{-- Header Logo --}}
        <header class="flex items-center gap-3">
            <img
                src="{{ asset('assets/images/logo.png') }}"
                class="w-10 h-10 md:w-12 md:h-12 rounded-xl object-contain">

            <div>
                <h1 class="text-lg md:text-xl font-bold tracking-wider text-white leading-tight">
                    SIPADA
                </h1>
                <p class="text-xs md:text-sm text-white/80 leading-tight">
                    Desa Cibuntu
                </p>
            </div>
        </header>

        {{-- Form Login (Tengah Layar) --}}
        <main class="flex flex-col items-center justify-center my-auto py-10">
            @include('partials.flash-messages')
            {{ $slot }}
        </main>

        {{-- Footer Kosong --}}
        <div></div>

    </div>

</body>
</html>