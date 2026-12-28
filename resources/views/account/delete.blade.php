<x-layouts.app :title="__('Delete account')">
    <h1 class="mb-6 text-2xl font-semibold">{{ __('Delete account') }}</h1>

    <section class="card max-w-xl space-y-4 text-sm text-slate-700">
        <p>{{ __('This deletes your account :email for good. It cannot be undone.', ['email' => $user->email]) }}</p>
        <ul class="list-disc space-y-1 pl-5">
            <li>{{ __('Deleted: name, e-mail address, profile picture, passkeys, authenticator app, favorites and connected AI apps.') }}</li>
            <li>{{ __('Kept: pages and attachments you created. They no longer show your name.') }}</li>
            <li>{{ __('Your entries in the activity log stay without your name and e-mail address.') }}</li>
        </ul>

        @if ($canDelete)
            <form method="post" action="{{ route('account.destroy') }}" class="flex flex-wrap gap-2" data-confirm="{{ __('Delete your account for good?') }}" data-confirm-action="{{ __('Delete account') }}" data-confirm-danger>
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">{{ __('Delete account') }}</button>
                <a href="{{ route('account.edit') }}" class="btn-ghost">{{ __('Cancel') }}</a>
            </form>
        @else
            <p class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-amber-800">{{ __('You are the only active administrator. Make somebody else an administrator first, then you can delete your account.') }}</p>
            <a href="{{ route('account.edit') }}" class="btn-secondary">{{ __('Back') }}</a>
        @endif
    </section>
</x-layouts.app>
