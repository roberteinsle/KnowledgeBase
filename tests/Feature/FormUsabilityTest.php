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

it('marks the edit form as unsaved after a rejected save, so leaving it warns', function () {
    $editor = member();
    $page = page(space([[$editor, SpaceRole::Editor]]), ['title' => 'A', 'content' => 'eins']);
    $form = route('pages.edit', $page);

    $this->actingAs($editor)->get($form)->assertSee('data-unsaved-guard', false)->assertDontSee('data-unsaved="1"', false);

    $this->actingAs($editor)->from($form)->followingRedirects()
        ->put(route('pages.update', $page), ['title' => 'A', 'content' => 'mein Text', 'version' => 0])
        ->assertSee('data-unsaved="1"', false)->assertSee('mein Text');
});

it('shows a message after saving with the inline editor', function () {
    $editor = member();
    $page = page(space([[$editor, SpaceRole::Editor]]), ['title' => 'A', 'content' => 'eins']);

    $this->actingAs($editor)
        ->putJson(route('pages.update', $page), ['title' => 'A', 'content' => 'zwei', 'version' => 1])
        ->assertOk()->assertJsonPath('url', $page->url());
    $this->actingAs($editor)->get($page->url())->assertSee(__('Page saved.'));
});

it('labels the title and search fields visibly', function () {
    $editor = member();
    $space = space([[$editor, SpaceRole::Editor]]);

    $this->actingAs($editor)->get(route('pages.create', $space))->assertSee('<label for="title" class="label">', false);
    $this->actingAs($editor)->get(route('search'))->assertSee('<label for="q" class="label">', false);
    $this->actingAs($editor)->get(route('home'))->assertSee('<label for="home-search" class="label">', false);
});
