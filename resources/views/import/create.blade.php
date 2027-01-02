<x-layouts.app :title="__('Import Markdown')">
    <h1 class="mb-2 text-2xl font-semibold">{{ __('Import Markdown') }}</h1>
    <p class="mb-6 max-w-3xl text-sm text-slate-600">
        {{ __('Upload Markdown files or a ZIP archive (e.g. an Obsidian vault or a Notion export), or paste Markdown directly. Folders become sub-pages, images become attachments, a title from the front matter or the first heading becomes the page title.') }}
    </p>

    <form method="post" action="{{ route('import.store', $space) }}" enctype="multipart/form-data" class="max-w-3xl space-y-6" data-upload
          data-msg-progress="{{ __('Uploading … :percent %') }}" data-msg-processing="{{ __('Importing …') }}" data-msg-error="{{ __('The import failed. Please try again.') }}"
          data-msg-too-large="{{ __('The file is too large. Maximum size: :size MB', ['size' => intdiv(config('knowledgebase.import.max_kb'), 1024)]) }}"
          x-data="{ mode: '{{ old('mode', 'file') }}' }">
        @csrf

        <div>
            <label for="parent_id" class="label">{{ __('Import into') }}</label>
            <select id="parent_id" name="parent_id" class="input" data-searchable data-search-placeholder="{{ __('Search pages') }}" data-search-empty="{{ __('No matching page.') }}" @if ($errors->has('parent_id') || $errors->has('parent_id.*')) aria-invalid="true" aria-describedby="parent_id-error" @endif>
                <option value="">{{ __('Top level of :space', ['space' => $space->name]) }}</option>
                @foreach ($targets as $target)
                    <option value="{{ $target['id'] }}" @selected((int) old('parent_id', $selectedParent) === $target['id'])>{{ str_repeat('— ', $target['depth']) }}{{ $target['title'] }}</option>
                @endforeach
            </select>
            <x-field-error name="parent_id" />
        </div>

        <fieldset>
            <legend class="label">{{ __('Source') }}</legend>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="tap-row flex items-center gap-2"><input type="radio" name="mode" value="file" x-model="mode" @checked(old('mode', 'file') === 'file')> {{ __('File upload') }}</label>
                <label class="tap-row flex items-center gap-2"><input type="radio" name="mode" value="paste" x-model="mode" @checked(old('mode') === 'paste')> {{ __('Paste text') }}</label>
            </div>
        </fieldset>

        <div x-show="mode === 'file'" class="card space-y-2">
            <label for="file" class="label">{{ __('File') }}</label>
            <input id="file" name="file" type="file" accept="{{ collect($extensions)->map(fn ($e) => '.'.$e)->implode(',') }}" @if ($errors->has('file') || $errors->has('file.*')) aria-invalid="true" aria-describedby="file-error" @endif
                   class="tap-row text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm">
            <x-field-error name="file" />
            <x-upload-progress name="file" />
            <ul class="list-disc pl-5 text-xs text-slate-500">
                @foreach ($importers as $importer)
                    <li>{{ __($importer->label()) }}: {{ collect($importer->extensions())->map(fn ($e) => '.'.$e)->implode(', ') }}</li>
                @endforeach
                <li>{{ __('Maximum size: :size MB', ['size' => intdiv(config('knowledgebase.import.max_kb'), 1024)]) }}</li>
            </ul>
        </div>

        <div x-show="mode === 'paste'" x-cloak class="card space-y-4">
            <div>
                <label for="title" class="label">{{ __('Title (optional)') }}</label>
                <input id="title" name="title" type="text" maxlength="255" value="{{ old('title') }}" class="input"
                       placeholder="{{ __('Taken from the first heading if empty') }}" @if ($errors->has('title') || $errors->has('title.*')) aria-invalid="true" aria-describedby="title-error" @endif>
                <x-field-error name="title" />
            </div>
            <div>
                <label for="markdown" class="label">{{ __('Markdown') }}</label>
                <textarea id="markdown" name="markdown" rows="16" maxlength="{{ config('knowledgebase.import.max_paste_chars') }}" class="input font-mono" @if ($errors->has('markdown') || $errors->has('markdown.*')) aria-invalid="true" aria-describedby="markdown-error" @endif>{{ old('markdown') }}</textarea>
                <x-field-error name="markdown" />
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary"><x-kb-icon name="upload" class="size-4" /> {{ __('Import') }}</button>
            <a href="{{ route('spaces.show', $space) }}" class="btn-ghost">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
