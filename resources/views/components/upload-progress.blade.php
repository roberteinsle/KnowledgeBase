@props(['name'])
{{-- Progress bar and error of a form[data-upload], filled by resources/js/upload.js --}}
<div data-upload-progress hidden class="flex w-full max-w-md items-center gap-3">
    <progress max="100" value="0" aria-label="{{ __('Upload progress') }}" class="h-2 min-w-0 flex-1 appearance-none overflow-hidden rounded-full border-0 bg-slate-200 [&::-webkit-progress-bar]:bg-slate-200 [&::-webkit-progress-value]:bg-indigo-600 [&::-moz-progress-bar]:bg-indigo-600"></progress>
    <span data-upload-text class="shrink-0 text-sm tabular-nums text-slate-600"></span>
</div>
<p data-upload-error id="{{ $name }}-upload-error" hidden role="alert" class="flex w-full items-start gap-1.5 text-sm text-red-700"><x-kb-icon name="warning" class="mt-0.5 size-4 shrink-0" /><span></span></p>
