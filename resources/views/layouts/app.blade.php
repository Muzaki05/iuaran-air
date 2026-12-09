<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'SIPADA') - Desa Cibuntu</title>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite([
        'resources/css/app.css',
        'resources/css/sidebar.css',
        'resources/css/navbar.css',
        'resources/js/app.js'
    ])
</head>

<body class="role-{{ strtolower((string) (auth()->user()?->role ?? 'guest')) }}">

    @include('partials.sidebar')
    <div class="app-sidebar-backdrop" id="sidebar-backdrop"></div>

    <main class="app-main">

        @include('partials.navbar')

        <div class="app-main__content">
            @include('partials.flash-messages')
            @yield('content')
        </div>

    </main>

</body>

</html>