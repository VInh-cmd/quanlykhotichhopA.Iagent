@props(['title' => ''])
<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}{{ !empty($title) ? ' | ' . $title : '' }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased">
        <div class="flex min-h-screen">
            <aside id="desktop-navigation" class="sticky top-0 hidden h-screen w-64 shrink-0 overflow-y-auto bg-slate-900 lg:block">
                @include('layouts.navigation')
            </aside>

            <dialog id="mobile-navigation" aria-label="Menu chính" class="app-navigation-dialog lg:hidden">
                @include('layouts.navigation', ['mobile' => true])
            </dialog>

            <div class="flex min-w-0 flex-1 flex-col">
                @include('layouts.header')

                <main class="min-w-0 flex-1">
                    @isset($header)
                        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    @endisset
                    {{ $slot }}
                </main>

                @include('layouts.footer')
            </div>
        </div>
        <x-toaster />
        @stack('scripts')
    </body>
</html>
