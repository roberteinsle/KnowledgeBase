{{-- Space switcher (Spaces module) and the space links other modules register in the "space" menu.
     Outside a space (home, spaces list, account …) the sidebar lists all spaces instead. --}}
@if ($current)
    <div class="border-b border-slate-200 pb-3">
        <div class="relative" x-data="{ open: false, q: '' }" @keydown.escape.window="open = false">
            <button type="button" @click="open = !open; $nextTick(() => open && $refs.filter.focus())" :aria-expanded="open" aria-haspopup="listbox"
                    class="tap-row flex w-full items-center gap-2 rounded-md px-2 py-2 text-left hover:bg-slate-100">
                <x-space-icon :space="$current" size="size-6" />
                <span class="min-w-0 flex-1 truncate text-[0.95rem] font-semibold text-slate-900">{{ $current->name }}</span>
                <x-kb-icon name="chevron-down" class="size-4 text-slate-500 transition" x-bind:class="open && 'rotate-180'" />
            </button>

            <div x-cloak x-show="open" @click.outside="open = false"
                 class="absolute inset-x-0 z-30 mt-1 rounded-lg border border-slate-200 bg-white shadow-lg">
                <div class="border-b border-slate-100 p-2">
                    <label for="space-filter" class="sr-only">{{ __('Search spaces') }}</label>
                    <input id="space-filter" x-ref="filter" x-model="q" type="search" class="input" placeholder="{{ __('Search spaces') }}" autocomplete="off">
                </div>
                <ul class="max-h-80 overflow-y-auto py-1" role="listbox" aria-label="{{ __('Spaces') }}">
                    @foreach ($spaces as $space)
                        <li x-show="q === '' || @js(mb_strtolower($space->name)).includes(q.toLowerCase())" role="option" @if ($space->is($current)) aria-selected="true" @endif>
                            <a href="{{ route('spaces.show', $space) }}" @class([
                                'tap-row flex items-center gap-2 px-3 py-1.5 text-sm hover:bg-slate-50',
                                'font-semibold text-indigo-700' => $space->is($current),
                            ])>
                                <x-space-icon :space="$space" size="size-5" /> <span class="truncate">{{ $space->name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('spaces.index') }}" class="block touch:py-3.5 border-t border-slate-100 px-3 py-2 text-xs text-slate-500 hover:bg-slate-50">{{ __('All spaces') }}</a>
            </div>
        </div>

        <nav class="mt-1 space-y-0.5" aria-label="{{ __('Space') }}">
            @foreach ($links as $link)
                @php($url = $link->urlFor($current->slug))
                <a href="{{ $url }}" @class([
                    'tap-row flex items-center gap-3 rounded-md px-2 py-1.5 text-sm',
                    'bg-slate-100 font-medium text-slate-900' => url()->current() === strtok($url, '?'),
                    'text-slate-700 hover:bg-slate-100' => url()->current() !== strtok($url, '?'),
                ])>
                    <x-kb-icon :name="$link->icon" class="size-4 text-slate-500" /> {{ __($link->label) }}
                </a>
            @endforeach
        </nav>
    </div>
@else
    <nav aria-label="{{ __('Spaces') }}" x-data="{ q: '' }">
        <div class="mb-2 flex items-center justify-between px-2">
            <h2 class="text-xs font-medium text-slate-500">{{ __('Spaces') }}</h2>
            @can('create', \App\Modules\Spaces\Models\Space::class)
                <a href="{{ route('filament.admin.resources.spaces.create') }}" title="{{ __('New space') }}"
                   class="grid size-6 touch:size-11 place-items-center rounded border border-slate-200 bg-white text-slate-600 hover:bg-slate-100">
                    <x-kb-icon name="plus" class="size-4" /><span class="sr-only">{{ __('New space') }}</span>
                </a>
            @endcan
        </div>
        @if ($spaces->isEmpty())
            <p class="px-2 py-1 text-sm text-slate-500">{{ __('You do not have access to any space yet.') }}</p>
        @else
            @if ($spaces->count() > 8)
                <label for="space-filter" class="sr-only">{{ __('Search spaces') }}</label>
                <input id="space-filter" x-model="q" type="search" class="input mb-2" placeholder="{{ __('Search spaces') }}" autocomplete="off">
            @endif
            <ul class="space-y-0.5">
                @foreach ($spaces as $space)
                    <li x-show="q === '' || @js(mb_strtolower($space->name)).includes(q.toLowerCase())">
                        <a href="{{ route('spaces.show', $space) }}" class="tap-row flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-slate-700 hover:bg-slate-100">
                            <x-space-icon :space="$space" size="size-5" /> <span class="truncate">{{ $space->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </nav>
@endif
