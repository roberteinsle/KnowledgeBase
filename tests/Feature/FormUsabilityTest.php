<?php

use App\Modules\Spaces\Enums\SpaceRole;

it('shows a validation error once, at the field and in plain words', function () {
    $editor = member(['locale' => 'de']);
    $space = space([[$editor, SpaceRole::Editor]]);
    $form = route('import.create', $space);

    $response = $this->actingAs($editor)->from($form)->followingRedirects()
        ->post(route('import.store', $space), ['mode' => 'file'])->assertOk();

    $response->assertSee('id="file-error"', false)->assertSee('aria-describedby="file-error"', false);
    expect(substr_count($response->getContent(), 'Bitte wähle eine Datei aus.'))->toBe(1);
});

it('asks for Markdown when nothing was pasted', function () {
    $editor = member(['locale' => 'de']);
    $space = space([[$editor, SpaceRole::Editor]]);

    $this->actingAs($editor)->from(route('import.create', $space))->followingRedirects()
        ->post(route('import.store', $space), ['mode' => 'paste'])
        ->assertSee('id="markdown-error"', false)->assertSee('Bitte füge Markdown-Text ein.');
});

it('still shows errors without a field on the page at the top', function () {
    $this->withViewErrors(['name' => 'Name error', 'other' => 'Something general'])
        ->blade('<x-field-error name="name" /><hr><x-flash />')
        ->assertSeeInOrder(['Name error', '<hr>', 'Something general'], false);

    $view = (string) $this->blade('<x-flash />');
    expect($view)->toContain('Something general')->not->toContain('Name error');
});

it('names the action in confirmations', function () {
    $admin = admin();
    $page = page(space());

    $this->actingAs($admin)->get($page->url())
        ->assertSee('data-confirm-action="'.__('Move to trash').'"', false)
        ->assertSee('data-confirm-danger', false);
});

it('makes the page selection searchable', function () {
    $editor = member();
    $page = page(space([[$editor, SpaceRole::Editor]]));

    $this->actingAs($editor)->get(route('pages.move', $page))->assertSee('data-searchable', false);
    $this->actingAs($editor)->get(route('pages.copy', $page))->assertSee('data-searchable', false);
    $this->actingAs($editor)->get(route('import.create', $page->space))->assertSee('data-searchable', false);
});
