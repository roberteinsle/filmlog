<?php

use App\Http\Middleware\EnsureLoginIsFresh;
use App\Livewire\Auth\Login;
use App\Mail\LoginLinkMail;
use App\Models\User;
use App\Services\LoginLinks;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

/**
 * Fordert einen Login-Link für die Admin-Adresse an und liefert das Token aus der Mail.
 */
function requestLoginToken(): string
{
    Mail::fake();

    Livewire::test(Login::class)
        ->set('email', 'admin@example.com')
        ->call('sendLink');

    $token = null;
    Mail::assertSent(LoginLinkMail::class, function (LoginLinkMail $mail) use (&$token) {
        $token = basename(parse_url($mail->url, PHP_URL_PATH));

        return true;
    });

    return $token;
}

test('guests are redirected to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['tonight', 'search', 'lists', 'diary', 'review', 'gaps']);

test('the login page renders without password field', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSeeLivewire(Login::class)
        ->assertSee('Login-Link senden')
        ->assertDontSee('Passwort');
});

test('a login link is mailed to the admin address', function () {
    Mail::fake();

    Livewire::test(Login::class)
        ->set('email', 'Admin@Example.com')
        ->call('sendLink')
        ->assertHasNoErrors()
        ->assertSet('linkSent', true);

    Mail::assertSent(LoginLinkMail::class, function (LoginLinkMail $mail) {
        return $mail->hasTo('Admin@Example.com')
            && $mail->validMinutes === 15
            && str_starts_with($mail->url, route('login').'/link/');
    });
});

test('a forged X-Forwarded-Host or X-Forwarded-Prefix header does not change generated links', function (string $header, string $value) {
    Route::get('/link-probe', fn (): string => route('login.link', ['token' => str_repeat('a', 64)]));

    $this->get('https://filmlog.test/link-probe', [$header => $value])
        ->assertOk()
        ->assertContent('https://filmlog.test/anmelden/link/'.str_repeat('a', 64));
})->with([
    'host' => ['X-Forwarded-Host', 'evil.example.net'],
    'prefix' => ['X-Forwarded-Prefix', '/evil'],
]);

test('links use https when the proxy terminates TLS', function () {
    Route::get('/link-probe', fn (): string => route('login'));

    $this->get('http://filmlog.test/link-probe', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])
        ->assertContent('https://filmlog.test/anmelden');
});

test('the login mail is sent only after the response', function () {
    Mail::fake();
    $this->withDefer();

    Livewire::test(Login::class)
        ->set('email', 'admin@example.com')
        ->call('sendLink')
        ->assertSet('linkSent', true);

    Mail::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();

    Mail::assertSentCount(1);
});

test('no mail is sent for other addresses, but the response looks the same', function () {
    Mail::fake();

    Livewire::test(Login::class)
        ->set('email', 'fremd@example.com')
        ->call('sendLink')
        ->assertHasNoErrors()
        ->assertSet('linkSent', true);

    Mail::assertNothingSent();
});

test('without a configured admin address nobody gets a login link', function (?string $adminEmail) {
    Mail::fake();
    config(['filmlog.admin_email' => $adminEmail]);

    Livewire::test(Login::class)
        ->set('email', 'admin@example.com')
        ->call('sendLink')
        ->assertSet('linkSent', true);

    Mail::assertNothingSent();
})->with(['missing' => [null], 'empty' => ['']]);

test('login link requests are throttled', function () {
    Mail::fake();

    $component = Livewire::test(Login::class)->set('email', 'admin@example.com');

    foreach (range(1, 3) as $attempt) {
        $component->call('sendLink')->assertHasNoErrors();
    }

    $component->call('sendLink')->assertHasErrors('email');
    Mail::assertSentCount(3);
});

test('at most 20 login mails are sent within 24 hours, regardless of the IP', function () {
    Mail::fake();
    Log::spy();
    $loginLinks = app(LoginLinks::class);

    foreach (range(1, 21) as $attempt) {
        $loginLinks->send('admin@example.com');
    }

    Mail::assertSentCount(20);
    Log::shouldHaveReceived('warning')->once();

    $this->travel(25)->hours();
    $loginLinks->send('admin@example.com');

    Mail::assertSentCount(21);
});

test('the page does not reveal that the daily mail limit is reached', function () {
    Mail::fake();
    config(['filmlog.login_link_daily_limit' => 1]);
    app(LoginLinks::class)->send('admin@example.com');

    Livewire::test(Login::class)
        ->set('email', 'admin@example.com')
        ->call('sendLink')
        ->assertHasNoErrors()
        ->assertSet('linkSent', true);

    Mail::assertSentCount(1);
});

test('opening the link only shows a confirmation and does not log in', function () {
    $token = requestLoginToken();

    $this->get(route('login.link', ['token' => $token]))
        ->assertOk()
        ->assertSee('Jetzt anmelden');

    $this->assertGuest();
});

test('confirming the link logs in and creates the admin account', function () {
    $token = requestLoginToken();

    $this->post(route('login.link.confirm', ['token' => $token]))
        ->assertRedirect(route('tonight'));

    $user = User::sole();
    expect($user->email)->toBe('admin@example.com')
        ->and($user->password)->toBeNull();
    $this->assertAuthenticatedAs($user);
});

test('a login link works only once', function () {
    $token = requestLoginToken();

    $this->post(route('login.link.confirm', ['token' => $token]));
    $this->post(route('logout'));

    $this->post(route('login.link.confirm', ['token' => $token]))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');
    $this->assertGuest();
});

test('a login link expires after 15 minutes', function () {
    $token = requestLoginToken();

    $this->travel(16)->minutes();

    $this->get(route('login.link', ['token' => $token]))->assertRedirect(route('login'));
    $this->post(route('login.link.confirm', ['token' => $token]))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('an unknown token is rejected', function () {
    $this->post(route('login.link.confirm', ['token' => str_repeat('x', 64)]))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('a login stays valid for 7 days', function () {
    $this->post(route('login.link.confirm', ['token' => requestLoginToken()]));

    $this->travel(6)->days();
    $this->get(route('tonight'))->assertOk();

    $this->travel(2)->days();
    $this->get(route('tonight'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('actions on an open page stop working when the 7 days are over', function (int $days, bool $staysLoggedIn) {
    $this->actingAs(User::factory()->create())
        ->withSession([EnsureLoginIsFresh::SESSION_KEY => now()->getTimestamp()]);

    // Livewire::test() überspringt die Middleware, deshalb eine echte Anfrage an den Update-Endpunkt.
    preg_match('/wire:snapshot="([^"]+)"/', $this->get(route('lists'))->assertOk()->getContent(), $match);
    $this->travel($days)->days();

    $response = $this->withHeaders(['X-Livewire' => '1'])->postJson(Livewire::getUpdateUri(), [
        'components' => [[
            'snapshot' => html_entity_decode($match[1], ENT_QUOTES),
            'updates' => [],
            'calls' => [['method' => '$refresh', 'params' => [], 'metadata' => []]],
        ]],
    ]);

    if ($staysLoggedIn) {
        $response->assertOk();
        $this->assertAuthenticated();
    } else {
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
})->with([
    'after 6 days' => [6, true],
    'after 8 days' => [8, false],
]);

test('a session without login timestamp is logged out', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('tonight'))
        ->assertRedirect(route('login'));
});

test('users can log out', function () {
    $this->actingAs(User::factory()->create())
        ->withSession([EnsureLoginIsFresh::SESSION_KEY => now()->getTimestamp()])
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('the login mail contains the link and its validity', function () {
    $html = (new LoginLinkMail(url: 'https://filmlog.test/anmelden/link/abc', validMinutes: 15))->render();

    expect($html)->toContain('https://filmlog.test/anmelden/link/abc')
        ->toContain('15 Minuten gültig');
});

test('the login mail uses the app colors, German texts and no images', function () {
    $mail = new LoginLinkMail(url: 'https://filmlog.test/anmelden/link/abc', validMinutes: 15);

    expect($mail->render())->toContain('background-color: #ffb900')
        ->toContain('Alle Rechte vorbehalten.')
        ->not->toContain('All rights reserved')
        ->not->toContain('<img');

    $mail->assertSeeInText('kopiere diesen Link in den Browser: https://filmlog.test/anmelden/link/abc');
    $mail->assertDontSeeInText('](');
});
