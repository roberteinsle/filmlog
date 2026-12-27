<?php

namespace App\Services;

use App\Mail\LoginLinkMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Einmal verwendbare Login-Links. Im Cache liegt nur der SHA-256-Hash des
 * Tokens, der Klartext steht ausschließlich in der verschickten Mail.
 */
class LoginLinks
{
    private const string CACHE_PREFIX = 'login-link:';

    private const string DAILY_LIMIT_KEY = 'login-link-mails';

    /**
     * Format der Tokens (Str::random(64)); wird auch als Routen-Constraint genutzt.
     */
    public const string TOKEN_PATTERN = '[A-Za-z0-9]{64}';

    /**
     * Verschickt einen Login-Link, falls die Adresse die des Admins ist.
     * Für alle anderen Adressen passiert bewusst nichts (keine Auskunft,
     * welche Adressen existieren). Der Versand läuft erst nach der Antwort,
     * damit auch die Antwortzeit nichts verrät.
     *
     * Ist die Tagesgrenze erreicht, geht keine Mail mehr raus. Das steht nur im
     * Log, denn eine Meldung auf der Seite würde die Admin-Adresse bestätigen.
     */
    public function send(string $email): void
    {
        if (! $this->isAdminEmail($email)) {
            return;
        }

        defer(function () use ($email): void {
            if (RateLimiter::tooManyAttempts(self::DAILY_LIMIT_KEY, (int) config('filmlog.login_link_daily_limit'))) {
                Log::warning('Tagesgrenze für Login-Mails erreicht, es wurde keine Mail verschickt.');

                return;
            }

            RateLimiter::hit(self::DAILY_LIMIT_KEY, 86400);

            $token = Str::random(64);
            $minutes = (int) config('filmlog.login_link_minutes');

            Cache::put(self::CACHE_PREFIX.hash('sha256', $token), Str::lower($email), now()->addMinutes($minutes));

            Mail::to($email)->send(new LoginLinkMail(
                url: route('login.link', ['token' => $token]),
                validMinutes: $minutes,
            ));
        });
    }

    /**
     * Prüft, ob ein Token noch gültig ist, ohne es zu verbrauchen.
     */
    public function isValid(string $token): bool
    {
        return $this->hasValidFormat($token) && Cache::has(self::CACHE_PREFIX.hash('sha256', $token));
    }

    /**
     * Verbraucht das Token und liefert das (ggf. neu angelegte) Admin-Konto.
     */
    public function consume(string $token): ?User
    {
        if (! $this->hasValidFormat($token)) {
            return null;
        }

        $email = Cache::pull(self::CACHE_PREFIX.hash('sha256', $token));

        if (! is_string($email) || ! $this->isAdminEmail($email)) {
            return null;
        }

        return User::firstOrCreate(
            ['email' => $email],
            ['name' => 'Admin', 'email_verified_at' => now()],
        );
    }

    private function hasValidFormat(string $token): bool
    {
        return preg_match('/^'.self::TOKEN_PATTERN.'$/', $token) === 1;
    }

    private function isAdminEmail(string $email): bool
    {
        $adminEmail = (string) config('filmlog.admin_email');

        // Ohne konfigurierte Admin-Adresse darf sich niemand anmelden.
        return $adminEmail !== '' && Str::lower(trim($email)) === Str::lower($adminEmail);
    }
}
