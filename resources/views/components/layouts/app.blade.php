<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @fluxAppearance
        @livewireStyles
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:text-zinc-900 focus:shadow dark:focus:bg-zinc-800 dark:focus:text-white">Skip to content</a>
        @auth
            <flux:sidebar sticky collapsible class="bg-zinc-50 dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700 print:hidden">
                <flux:sidebar.header>
                    <flux:sidebar.brand
                        href="#"
                        logo="https://fluxui.dev/img/demo/logo.png"
                        logo:dark="https://fluxui.dev/img/demo/dark-mode-logo.png"
                        name="{{  config('app.name') }}"
                    />
                    <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
                </flux:sidebar.header>
                <flux:sidebar.nav aria-label="Main">
                    <flux:sidebar.item icon="home" :href="route('home')" wire:navigate>Home</flux:sidebar.item>
                    <flux:sidebar.item icon="arrow-up-tray" :href="route('import')" wire:navigate>Bulk import</flux:sidebar.item>
                    <flux:sidebar.item icon="signal" :href="route('check-ins')" wire:navigate>Check-ins</flux:sidebar.item>
                    @if (auth()->user()->is_admin || auth()->user()->is_oversight_admin)
                        <flux:separator class="my-2" />
                        <flux:sidebar.item icon="shield-check" :href="route('admin.dashboard')" wire:navigate>{{ auth()->user()->is_admin ? 'Admin' : 'Dashboard' }}</flux:sidebar.item>
                    @endif
                </flux:sidebar.nav>
                <flux:sidebar.spacer />
                <flux:sidebar.nav aria-label="Settings">
                    <flux:sidebar.item icon="cog-6-tooth" :href="route('settings')" wire:navigate>My settings</flux:sidebar.item>
                </flux:sidebar.nav>
                <flux:sidebar.nav aria-label="Account">
                    <form method="post" action="{{ route('auth.logout') }}">
                        @csrf
                        <flux:sidebar.item icon="arrow-right-start-on-rectangle" type="submit">Logout</flux:sidebar.item>
                    </form>
                </flux:sidebar.nav>
            </flux:sidebar>
        @endauth
        <flux:header class="lg:hidden print:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
        </flux:header>

        <flux:main role="main" id="main-content">
            {{ $slot }}
        </flux:main>

        <flux:toast />
        @fluxScripts
        @stack('scripts')
    </body>
</html>
