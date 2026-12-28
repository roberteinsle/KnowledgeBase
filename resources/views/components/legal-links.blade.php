{{-- Links to the legal pages; only those with a text (workspace settings). --}}
@php($workspace = \App\Modules\Workspace\Models\Workspace::current())
@if (filled($workspace->privacy_policy) || filled($workspace->terms_of_use))
    <nav {{ $attributes->class('flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500') }} aria-label="{{ __('Legal information') }}">
        @if (filled($workspace->privacy_policy))
            <a href="{{ route('legal.privacy') }}" class="tap hover:text-indigo-700 hover:underline">{{ __('Privacy policy') }}</a>
        @endif
        @if (filled($workspace->terms_of_use))
            <a href="{{ route('legal.terms') }}" class="tap hover:text-indigo-700 hover:underline">{{ __('Terms of use') }}</a>
        @endif
    </nav>
@endif
