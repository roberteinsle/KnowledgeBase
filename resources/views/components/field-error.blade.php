@props(['name', 'id' => null])
{{-- Error right at the field. The slot is rendered before the layout, so <x-flash> can skip what is shown here. --}}
@php
    $messages = collect($errors->getMessages())
        ->filter(fn ($list, $key) => $key === $name || str_starts_with($key, $name.'.'));
    request()->attributes->set('field_errors', [...request()->attributes->get('field_errors', []), ...$messages->keys()->all()]);
@endphp
@if ($messages->isNotEmpty())
    <p id="{{ $id ?? $name.'-error' }}" class="mt-1 flex items-start gap-1.5 text-sm text-red-700" role="alert">
        <x-kb-icon name="warning" class="mt-0.5 size-4 shrink-0" />
        <span>{{ $messages->flatten()->unique()->implode(' ') }}</span>
    </p>
@endif
