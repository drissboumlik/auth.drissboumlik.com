<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layout.header-parts.head-meta')

        @yield('pre-header-assets')
        @include('layout.header-parts.assets')
        @vite(['resources/js/pages/auth.js'])
        @yield('post-header-assets')
        <title>{{ ($title ?? 'Auth') . config('ui.page.title') }}</title>
    </head>
    <body class="antialiased {{ ($mode ?? config('ui.theme.default')) . '-mode' }}">
        <script>
            (function () {
                const name = 'mode_' + @json(config('app.name'));
                const parts = ('; ' + document.cookie).split('; ' + name + '=');
                const saved = parts.length === 2 ? parts.pop().split(';').shift() : null;
                if (saved === 'light') {
                    document.body.classList.remove('dark-mode');
                    document.body.classList.add('light-mode');
                } else if (saved === 'dark') {
                    document.body.classList.remove('light-mode');
                    document.body.classList.add('dark-mode');
                }
            })();
        </script>
        <div class="wrapper min-h-screen">
            @yield('content')
        </div>
        @include('addons.toggle-darkmode')
    </body>
</html>
