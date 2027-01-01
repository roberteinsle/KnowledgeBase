@props(['title' => null])
@php
    $user = auth()->user();
    $navigation = app(\App\Core\Navigation\NavigationRegistry::class);
    $sidebar = app(\App\Core\Sidebar\SidebarRegistry::class)->renderFor($user);
    $workspace = \App\Modules\Workspace\Models\Workspace::current();
    $isActive = fn ($item) => collect($item->activeRoutes ?: [$item->route])->contains(fn ($pattern) => request()->routeIs($pattern));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>{{ $title ? $title.' · ' : '' }}{{ $workspace->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-slate-900 antialiased" data-label-busy="{{ __('Please wait …') }}" data-label-cancel="{{ __('Cancel') }}" data-label-close="{{ __('Close') }}" data-label-copy-failed="{{ __('Copying failed. Please select the text and copy it yourself.') }}" x-data="{ nav: false }" @keydown.escape.window="nav = false">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">{{ __('Skip to content') }}</a>

<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-14 max-w-screen-2xl items-center gap-3 px-4">
        <a href="{{ route('home') }}" class="tap-row flex shrink-0 items-center gap-2 touch:min-w-11 font-semibold text-slate-900">
            <img src="{{ asset('favicon.svg') }}" alt="" class="size-8">
            <span class="hidden sm:inline">{{ $workspace->name }}</span>
        </a>

        <nav class="ml-4 hidden items-center gap-1 lg:flex" aria-label="{{ __('Main areas') }}">
            @foreach ($navigation->for($user, 'main') as $item)
                @continue($item->key === 'search')
                <a href="{{ route($item->route) }}" @class([
                    'rounded-md px-3 py-1.5 text-sm font-medium',
                    'bg-slate-100 text-slate-900' => $isActive($item),
                    'text-slate-600 hover:bg-slate-100' => ! $isActive($item),
                ]) @if ($isActive($item)) aria-current="page" @endif>{{ __($item->label) }}</a>
            @endforeach
        </nav>

        <form action="{{ route('search') }}" method="get" role="search" class="mx-auto hidden w-full max-w-xl items-center gap-2 md:flex">
            <label for="global-search" class="shrink-0 text-sm font-medium text-slate-700">{{ __('Search') }}</label>
            <div class="relative flex-1">
                <x-kb-icon name="search" class="pointer-events-none absolute left-3 top-2.5 size-4 text-slate-400" />
                <input id="global-search" name="q" type="search" value="{{ request()->routeIs('search') ? request('q') : '' }}"
                       placeholder="{{ __('Search pages and attachments') }}" maxlength="200"
                       class="input pl-9" autocomplete="off" data-shortcut="/">
            </div>
        </form>

        <div class="ml-auto md:ml-0" x-data="{ open: false }" @keydown.escape.window="open = false">
            <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                    class="tap-row flex items-center gap-2 rounded-full p-1 pr-2 text-sm text-slate-700 hover:bg-slate-100">
                <img src="{{ $user->avatarUrl() }}" alt="" class="size-8 rounded-full object-cover">
                <span class="hidden max-w-40 truncate lg:inline">{{ $user->name }}</span>
                <x-kb-icon name="chevron-down" class="size-4" />
            </button>
            <div x-cloak x-show="open" @click.outside="open = false" role="menu"
                 class="absolute right-4 mt-2 w-60 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                <div class="border-b border-slate-100 px-4 py-2 text-xs text-slate-500">{{ $user->email }}</div>
                @foreach ($navigation->for($user, 'account') as $item)
                    <a href="{{ route($item->route) }}" role="menuitem" class="tap-row flex items-center gap-3 px-4 py-2 text-sm hover:bg-slate-50">
                        <x-kb-icon :name="$item->icon" class="size-4 text-slate-500" /> {{ __($item->label) }}
                    </a>
                @endforeach
                <form method="post" action="{{ route('logout') }}" class="border-t border-slate-100">
                    @csrf
                    <button type="submit" role="menuitem" class="tap-row flex w-full items-center gap-3 px-4 py-2 text-sm hover:bg-slate-50">
                        <x-kb-icon name="logout" class="size-4 text-slate-500" /> {{ __('Sign out') }}
                    </button>
                </form>
                <p class="border-t border-slate-100 px-4 py-2 text-xs text-slate-400">{{ __('Version') }} {{ config('knowledgebase.version') }}</p>
            </div>
        </div>
    </div>
</header>

<div class="mx-auto flex max-w-screen-2xl">
    {{-- One sidebar: a column on desktop, a slide-in panel on phones. --}}
    <div x-cloak x-show="nav" @click="nav = false" class="fixed inset-0 top-14 z-20 bg-slate-900/30 md:hidden"></div>
    <aside id="sidebar" class="fixed bottom-[calc(3.875rem+env(safe-area-inset-bottom))] left-0 top-14 z-20 w-72 max-md:w-[min(22rem,calc(100vw-2.5rem))] shrink-0 overflow-y-auto border-r border-slate-200 bg-slate-50 px-3 py-3 max-md:hidden md:sticky md:bottom-auto md:h-[calc(100vh-3.5rem)]"
           :class="{ 'max-md:hidden': !nav }" aria-label="{{ __('Navigation') }}">
        @foreach ($sidebar as $section)
            {{ $section }}
        @endforeach
    </aside>

    <main id="main" class="min-w-0 flex-1 px-4 pb-24 pt-6 md:px-8 md:pb-10">
        @if ($sidebar !== [])
            <button type="button" @click="nav = true" class="btn-secondary mb-4 md:hidden" aria-controls="sidebar" :aria-expanded="nav">
                <x-kb-icon name="bars" class="size-4" /> {{ __('Spaces and pages') }}
            </button>
        @endif

        <x-flash />

        {{ $slot }}
    </main>
</div>

{{-- Mobile: bottom tab bar with the main areas --}}
<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="{{ __('Main areas') }}">
    <ul class="flex">
        @foreach ($navigation->mobileTabs($user) as $item)
            <li class="flex-1">
                <a href="{{ route($item->route) }}" @class([
                    'flex flex-col items-center gap-0.5 py-2 text-xs',
                    'text-indigo-700' => $isActive($item),
                    'text-slate-500' => ! $isActive($item),
                ]) @if ($isActive($item)) aria-current="page" @endif>
                    <x-kb-icon :name="$item->icon" class="size-6" /> {{ __($item->label) }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
</body>
</html>
