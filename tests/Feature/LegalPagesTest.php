<?php

use App\Core\Activity\Activity;
use App\Filament\Pages\WorkspaceSettings;
use App\Modules\Workspace\Models\Workspace;
use Livewire\Livewire;

it('has no legal pages and no links without a text', function () {
    $this->get('/privacy')->assertNotFound();
    $this->get('/terms')->assertNotFound();
    $this->get('/login')->assertOk()->assertDontSee('/privacy', false)->assertDontSee('/terms', false);
});

it('shows the texts to guests and links them on the sign-in and account page', function () {
    Workspace::current()->update(['privacy_policy' => "## Zwecke\n\nNur **Notwendiges**.", 'terms_of_use' => 'Bitte freundlich bleiben.']);

    $this->get('/privacy')->assertOk()->assertSee('<strong>Notwendiges</strong>', false);
    $this->get('/terms')->assertOk()->assertSee('Bitte freundlich bleiben.');
    $this->get('/login')->assertSee(route('legal.privacy'), false)->assertSee(route('legal.terms'), false);
    $this->actingAs(member())->get('/account')->assertSee(route('legal.privacy'), false)->assertSee(route('legal.terms'), false);
});

it('links only the page that has a text', function () {
    Workspace::current()->update(['privacy_policy' => 'Text']);

    $this->get('/login')->assertSee(route('legal.privacy'), false)->assertDontSee(route('legal.terms'), false);
});

it('escapes HTML and drops unsafe links', function () {
    Workspace::current()->update(['privacy_policy' => "<script>alert(1)</script>\n\n[x](javascript:alert(2))"]);

    $this->get('/privacy')->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert(2)', false);
});

it('saves the texts in the settings without copying them into the activity log', function () {
    $this->actingAs(admin());

    Livewire::test(WorkspaceSettings::class)
        ->fillForm(['name' => 'Wissen', 'default_locale' => 'de', 'privacy_policy' => 'Geheimer Entwurf', 'terms_of_use' => null])
        ->call('save')->assertHasNoFormErrors();

    expect(Workspace::current()->privacy_policy)->toBe('Geheimer Entwurf');
    expect(Activity::query()->get()->toJson())->not->toContain('Geheimer Entwurf');
});
