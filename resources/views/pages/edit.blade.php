@php($isNew = $page === null)
<x-layouts.app :title="$isNew ? __('New page') : __('Edit: :title', ['title' => $page->title])">
    <form method="post" action="{{ $isNew ? route('pages.store', $space) : route('pages.update', $page) }}" data-editor-form data-unsaved-guard @if ($errors->any()) data-unsaved="1" @endif data-busy-label="{{ __('Saving …') }}" class="space-y-4 max-md:pb-16">
        @csrf
        @unless ($isNew) @method('PUT') <input type="hidden" name="version" value="{{ old('version', $page->version) }}"> @endunless
        @if ($isNew && $parent) <input type="hidden" name="parent_id" value="{{ $parent->id }}"> @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-500">
                @if ($isNew)
                    {{ $parent ? __('New sub-page of “:title”', ['title' => $parent->title]) : __('New page in :space', ['space' => $space->name]) }}
                @else
                    {{ __('Editing version :version', ['version' => $page->version]) }}
                @endif
            </p>
            {{-- On phones the buttons sit above the tab bar, within reach of the thumb. --}}
            <div class="flex gap-2 max-md:fixed max-md:inset-x-0 max-md:bottom-[calc(3.875rem+env(safe-area-inset-bottom))] max-md:z-20 max-md:border-t max-md:border-slate-200 max-md:bg-white max-md:px-4 max-md:py-2 max-md:*:flex-1">
                <a href="{{ $isNew ? ($parent ? $parent->url() : route('spaces.show', $space)) : $page->url() }}" class="btn-ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="btn-primary">{{ __('Save') }}</button>
            </div>
        </div>

        <div>
            <label for="title" class="label">{{ __('Title') }}</label>
            <input id="title" name="title" type="text" required maxlength="255" autofocus
                   value="{{ old('title', $page?->title) }}"
                   class="w-full border-0 border-b border-slate-200 bg-transparent px-0 py-2 text-3xl font-semibold focus:border-indigo-500 focus:ring-0 focus:outline-none" @if ($errors->has('title') || $errors->has('title.*')) aria-invalid="true" aria-describedby="title-error" @endif>
            <x-field-error name="title" />
        </div>

        <div>
            <label for="labels" class="label">{{ __('Labels') }}</label>
            <input id="labels" name="labels" type="text" maxlength="1000" class="input"
                   value="{{ old('labels', $page?->labels->pluck('name')->implode(', ')) }}"
                   placeholder="{{ __('e.g. onboarding, how-to') }}" @if ($errors->has('labels') || $errors->has('labels.*')) aria-invalid="true" aria-describedby="labels-error" @endif>
            <x-field-error name="labels" />
            <p class="mt-1 text-xs text-slate-500">{{ __('Separate labels with commas.') }}</p>
        </div>

        <x-field-error name="content" />
        <div class="kb-editor overflow-hidden rounded-lg border border-slate-300 bg-white" data-editor
             data-placeholder="{{ __('Start writing … Markdown shortcuts like # or - work.') }}"
             data-label-rich="{{ __('Editor') }}" data-label-source="{{ __('Markdown') }}"
             data-preview-url="{{ route('pages.preview') }}" data-preview-empty="{{ __('Nothing to preview yet.') }}"
             data-preview-error="{{ __('The preview could not be updated. It tries again as soon as you type.') }}"
             data-msg-open-error="{{ __('The editor could not be opened. Please reload the page and try again.') }}"
             data-slash-labels="{{ json_encode(\App\Modules\Pages\Support\EditorLabels::slash()) }}"
             data-placeholders="{{ json_encode(\App\Modules\Pages\Support\EditorLabels::placeholders()) }}">
            <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50 px-2 py-1" data-editor-toolbar hidden>
                @foreach ([
                    ['bold', 'B', __('Bold')], ['italic', 'I', __('Italic')], ['strike', 'S', __('Strikethrough')], ['code', '</>', __('Code')],
                    ['h2', 'H2', __('Heading')], ['h3', 'H3', __('Subheading')], ['bulletList', '•', __('Bullet list')], ['orderedList', '1.', __('Numbered list')],
                    ['taskList', '☑', __('Task list')], ['blockquote', '❝', __('Quote')], ['codeBlock', '{ }', __('Code block')], ['table', '▦', __('Table')],
                    ['link', '🔗', __('Link')], ['hr', '—', __('Divider')], ['toc', '☰', __('Table of contents')],
                ] as [$cmd, $text, $title])
                    <button type="button" data-cmd="{{ $cmd }}" title="{{ $title }}" aria-label="{{ $title }}" class="min-w-8 touch:min-h-11 touch:min-w-11 rounded px-2 py-1 text-sm font-medium text-slate-700 hover:bg-slate-200">{{ $text }}</button>
                @endforeach
                <span class="ml-auto"></span>
                <button type="button" data-mode-toggle class="tap-row rounded px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-200">{{ __('Markdown') }}</button>
            </div>
            <div data-editor-mount hidden></div>
            <div class="lg:flex" data-source-pane>
                {{-- Without JavaScript this plain Markdown field is the editor. --}}
                <label for="content" class="sr-only">{{ __('Content (Markdown)') }}</label>
                <textarea id="content" name="content" rows="24" maxlength="1000000" data-editor-source @if ($errors->has('content') || $errors->has('content.*')) aria-invalid="true" aria-describedby="content-error" @endif
                          class="block min-h-[24rem] w-full border-0 px-4 py-3 font-mono text-sm touch:text-base focus:ring-0 focus:outline-none lg:w-1/2">{{ old('content', $page?->content) }}</textarea>
                {{-- Live preview next to the Markdown source (filled by resources/js/editor.js) --}}
                <section data-preview hidden aria-live="polite" aria-label="{{ __('Preview') }}"
                         class="kb-prose prose prose-slate max-w-none border-t border-slate-200 bg-slate-50/50 px-4 py-3 lg:w-1/2 lg:border-l lg:border-t-0"><p data-preview-loading class="text-slate-500">{{ __('Loading the preview …') }}</p></section>
            </div>
        </div>
    </form>
</x-layouts.app>
