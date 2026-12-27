<?php

it('sends security headers', function () {
    app()->detectEnvironment(fn () => 'production');

    $response = $this->get('/login');

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin');
    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")->toContain("default-src 'self'");
});

it('sends HSTS over HTTPS', function () {
    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
});

it('rate limits every route', function () {
    $user = member();
    foreach (range(1, 180) as $i) {
        $this->actingAs($user)->get('/spaces');
    }

    $this->actingAs($user)->get('/spaces')->assertTooManyRequests();
});

it('does not leak details in errors', function () {
    config(['app.debug' => false]);

    $this->actingAs(member())->get('/pages/999999')->assertNotFound()->assertDontSee('ModelNotFoundException');
});

it('allows blob workers for uploads but nothing from other origins', function () {
    app()->detectEnvironment(fn () => 'production');

    $csp = $this->get('/login')->headers->get('Content-Security-Policy');

    expect($csp)->toContain("worker-src 'self' blob:")->toContain("img-src 'self' data: blob:")->not->toContain('https:');
});

it('allows the OAuth callback as form target on the consent page only', function () {
    app()->detectEnvironment(fn () => 'production');
    $clientId = $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback']])->json('client_id');
    $query = http_build_query([
        'client_id' => $clientId, 'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'response_type' => 'code',
        'scope' => 'mcp:use', 'state' => 'x', 'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256',
    ]);

    $consent = $this->actingAs(member())->get('/oauth/authorize?'.$query)->assertOk();
    expect($consent->headers->get('Content-Security-Policy'))->toContain("form-action 'self' https://claude.ai;");

    expect($this->get('/account')->headers->get('Content-Security-Policy'))->toContain("form-action 'self';");
});

it('takes the visitor IP from the web server, not from X-Forwarded-For', function () {
    $server = ['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '203.0.113.99, 172.70.0.9', 'HTTP_X_FORWARDED_PROTO' => 'https'];

    $this->withServerVariables($server)->get('/login')->assertOk()->assertHeader('Strict-Transport-Security');

    expect(request()->ip())->toBe('198.51.100.7');
});

it('cannot evade the sign-in link limit with a forged X-Forwarded-For', function () {
    foreach (range(1, 30) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => "203.0.113.$i"])
            ->post('/login/link', ['email' => "person$i@example.com"])->assertRedirect('/login');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '203.0.113.200'])
        ->post('/login/link', ['email' => 'person31@example.com'])->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.8', 'HTTP_X_FORWARDED_FOR' => '203.0.113.200'])
        ->post('/login/link', ['email' => 'person32@example.com'])->assertRedirect('/login');
});

it('limits sign-in link requests per IP and day', function () {
    $request = fn (int $i, string $ip = '198.51.100.7') => $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post('/login/link', ['email' => "person$i@example.com"]);

    // 25 per hour stay below the hourly limit of 30.
    foreach (range(1, 100) as $i) {
        $request($i)->assertRedirect('/login');
        if ($i % 25 === 0) {
            $this->travel(61)->minutes();
        }
    }

    $request(101)->assertTooManyRequests();
    $request(102, '198.51.100.8')->assertRedirect('/login');

    $this->travel(1)->days();
    $request(103)->assertRedirect('/login');
});
