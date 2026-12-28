<?php

use App\Core\Activity\Activity;
use App\Models\User;
use App\Modules\Spaces\Enums\SpaceRole;
use App\Modules\Workspace\Services\UserService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(fn () => Storage::fake('local'));

function freshlyConfirmed(): array
{
    return ['auth.password_confirmed_at' => now()->unix()];
}

it('deletes the own account after a fresh confirmation', function () {
    admin();
    $user = member();

    $this->actingAs($user)->withSession(freshlyConfirmed())->get('/account/delete')
        ->assertOk()->assertSee($user->email);
    $this->withSession(freshlyConfirmed())->delete('/account')
        ->assertRedirect('/login')->assertSessionHas('status');

    expect(User::query()->find($user->id))->toBeNull();
    $this->assertGuest();
    $this->get('/account')->assertRedirect('/login');
});

it('needs a fresh confirmation, also for the direct request', function (?int $age) {
    admin();
    $user = member();
    $session = $age === null ? [] : ['auth.password_confirmed_at' => now()->unix() - $age];

    $this->actingAs($user)->withSession($session)->get('/account/delete')->assertRedirect(route('password.confirm'));
    $this->withSession($session)->delete('/account')->assertRedirect(route('account.delete'));

    expect(User::query()->find($user->id))->not->toBeNull();
})->with(['never confirmed' => null, 'too long ago' => 901]);

it('requires sign-in', function () {
    $this->get('/account/delete')->assertRedirect('/login');
    $this->delete('/account')->assertRedirect('/login');
});

it('keeps the last active administrator', function () {
    $admin = admin();
    User::factory()->admin()->create(['is_active' => false]);

    $this->actingAs($admin)->withSession(freshlyConfirmed())->get('/account/delete')
        ->assertOk()->assertDontSee('data-confirm-danger', false);
    $this->withSession(freshlyConfirmed())->delete('/account')->assertRedirect(route('account.delete'));

    expect(User::query()->find($admin->id))->not->toBeNull();
    expect(fn () => app(UserService::class)->delete($admin))->toThrow(ValidationException::class);
});

it('lets an administrator go when another one remains', function () {
    admin();
    $second = User::factory()->admin()->create();

    $this->actingAs($second)->withSession(freshlyConfirmed())->delete('/account')->assertRedirect('/login');

    expect(User::query()->find($second->id))->toBeNull();
});

it('leaves no personal data behind, whoever deletes the account', function () {
    $this->actingAs(admin());
    $users = app(UserService::class);
    $user = $users->create(['name' => 'Max Mustermann', 'email' => 'max@example.com', 'role' => 'member', 'is_active' => true]);
    $other = $users->create(['name' => 'Lena Beispiel', 'email' => 'lena@example.com', 'role' => 'member', 'is_active' => true]);
    $users->update($user, ['name' => 'Max Muster', 'email' => 'muster@example.com', 'role' => 'member', 'is_active' => true]);

    $this->actingAs($user)->post(route('account.avatar.store'), ['avatar' => UploadedFile::fake()->image('me.png')]);
    $path = $user->fresh()->avatar_path;
    Storage::disk('local')->assertExists($path);

    foreach ([$user->id => str_repeat('a', 80), $other->id => str_repeat('b', 80)] as $id => $token) {
        DB::table('oauth_access_tokens')->insert(['id' => $token, 'user_id' => $id, 'client_id' => fake()->uuid(), 'revoked' => false, 'expires_at' => now()->addHour()]);
        DB::table('oauth_refresh_tokens')->insert(['id' => $token, 'access_token_id' => $token, 'revoked' => false, 'expires_at' => now()->addDay()]);
    }

    $users->delete($user->fresh());

    Storage::disk('local')->assertMissing($path);
    expect(DB::table('oauth_access_tokens')->pluck('id')->all())->toBe([str_repeat('b', 80)]);
    expect(DB::table('oauth_refresh_tokens')->pluck('access_token_id')->all())->toBe([str_repeat('b', 80)]);

    $log = Activity::query()->get()->toJson();
    expect($log)->not->toContain('max@example.com')->not->toContain('muster@example.com')->not->toContain('Max Muster')
        ->toContain('lena@example.com')
        ->toContain('user.deleted');
    expect(Activity::query()->where('action', 'user.created')->where('subject_id', $user->id)->sole()->properties)->toBe(['role' => 'member']);
});

it('keeps the pages of a deleted account', function () {
    admin();
    $user = member();
    $space = space([[$user, SpaceRole::Editor]]);
    $page = page($space, ['title' => 'Bleibt'], null, $user);

    app(UserService::class)->delete($user);

    expect($page->fresh())->not->toBeNull();
    expect($page->fresh()->created_by)->toBeNull();
});

it('links the deletion on the account page', function () {
    $this->actingAs(member())->get('/account')->assertSee(route('account.delete'), false);
});
