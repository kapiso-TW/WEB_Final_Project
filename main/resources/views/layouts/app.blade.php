<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Bootstrap JavaScript Bundle with Popper -->
        <script
            src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/js/bootstrap.bundle.min.js" 
            integrity="sha384-/bQdsTh/da6pkI1MST/rWKFNjaCP5gBSY4sEBT38Q/9RBh9AH40zEOg7Hlq2THRZ" 
            crossorigin="anonymous">
        </script>

        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-F3w7mX95PdgyTmZZMECAngseQB83DfGTowi0iMjiWaeVhAn4FJkqJByhZMI3AhiU" crossorigin="anonymous">
        
        <!-- 全域共用 CSS -->
        @vite(['resources/css/app.css'])

        <!-- 接收各分頁 @push('styles') -->
        @stack('styles')
    </head>

    <body class="d-flex">
        <aside class="app-sidebar d-none d-lg-block flex-shrink-0 p-3">
            <h2 class="h5 mb-3">系統選單</h2>
            @include('layouts.navigation')
        </aside>

        <div class="app-sidebar offcanvas offcanvas-start d-lg-none" tabindex="-1" id="app-menu" aria-labelledby="app-menu-title">
            <div class="offcanvas-header">
                <h2 class="h5 offcanvas-title" id="app-menu-title">系統選單</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="關閉選單"></button>
            </div>
            <div class="offcanvas-body">
                @include('layouts.navigation')
            </div>
        </div>

        <div class="app-workspace flex-grow-1">
            <header class="app-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" data-bs-toggle="offcanvas"
                            data-bs-target="#app-menu" aria-controls="app-menu">選單</button>
                    <span class="fw-bold">Volleyball System</span>
                </div>
                <div class="app-account d-flex align-items-center gap-2">
                    <span class="text-truncate">{{ Auth::user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0 flex-shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">登出</button>
                    </form>
                </div>
            </header>

            <main class="app-main">
                @yield('content')
            </main>
        </div>
    </body>
</html>