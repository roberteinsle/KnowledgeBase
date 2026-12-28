<x-layouts.guest :title="$title" wide>
    <h2 class="mb-4 text-2xl font-semibold">{{ $title }}</h2>
    {{-- Raw HTML in the Markdown is escaped (LegalController). --}}
    <div class="kb-prose prose prose-slate max-w-none break-words">{!! $html !!}</div>
    <p class="mt-6 text-sm"><a href="{{ route('home') }}" class="tap text-indigo-700 hover:underline">{{ auth()->check() ? __('Home') : __('Sign in') }} →</a></p>
</x-layouts.guest>
