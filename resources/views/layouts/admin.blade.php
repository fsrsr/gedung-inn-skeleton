<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@hasSection('title')@yield('title') | @endif Admin {{ config('app.name') }}</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    {{-- Navbar atas untuk layar kecil --}}
    <nav class="navbar navbar-dark navbar-gi d-lg-none">
        <div class="container-fluid">
            <span class="navbar-brand">Admin {{ config('app.name') }}</span>
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarAdmin"
                    aria-controls="sidebarAdmin" aria-label="Buka menu admin">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>

    <div class="d-flex">
        <aside class="offcanvas-lg offcanvas-start sidebar-admin text-white" tabindex="-1" id="sidebarAdmin"
               aria-labelledby="sidebarAdminLabel" style="width: 240px;">
            <div class="offcanvas-header d-lg-none">
                <h5 class="offcanvas-title" id="sidebarAdminLabel">Menu Admin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
                        data-bs-target="#sidebarAdmin" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column p-3 w-100">
                <a href="{{ url('/admin') }}" class="d-none d-lg-block text-white text-decoration-none fs-5 fw-semibold mb-4">
                    Admin {{ config('app.name') }}
                </a>
                {{-- Link menu diisi bertahap di Sprint 2 s.d. 5 --}}
                <ul class="nav nav-pills flex-column gap-1">
                    @yield('sidebar')
                </ul>
                <div class="mt-auto pt-4">
                    @auth
                        <div class="small opacity-75 mb-2">{{ auth()->user()->name }}</div>
                        <form method="POST" action="{{ url('/logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-light w-100">Keluar</button>
                        </form>
                    @endauth
                </div>
            </div>
        </aside>

        <main class="flex-grow-1 p-3 p-lg-4" style="min-width: 0;">
            @hasSection('page_title')
                <h1 class="h4 mb-4">@yield('page_title')</h1>
            @endif
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
