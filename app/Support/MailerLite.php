<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Subscribe site form emails to MailerLite.
 *
 * Supports Classic API (X-MailerLite-ApiKey → api.mailerlite.com/api/v2)
 * and the newer API (Bearer → connect.mailerlite.com/api).
 * Credentials live in .env — never hardcode keys in the app.
 */
class MailerLite
{
    public static function enabled(): bool
    {
        return filled(config('services.mailerlite.key'));
    }

    /**
     * @param  array{email: string, name?: ?string, fields?: array<string, mixed>}  $subscriber
     * @param  string|null  $group  Logical group key: newsletter|contact|quote|trade|catalogue
     */
    public static function subscribe(array $subscriber, ?string $group = 'newsletter'): bool
    {
        if (! static::enabled()) {
            Log::info('MailerLite skipped (no API key configured)', ['group' => $group]);

            return false;
        }

        $email = strtolower(trim((string) ($subscriber['email'] ?? '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $name = filled($subscriber['name'] ?? null) ? trim((string) $subscriber['name']) : null;
        // Classic MailerLite only accepts known subscriber fields (phone, company, etc.).
        $allowed = ['phone', 'company', 'last_name', 'city', 'country', 'state', 'zip'];
        $fields = [];
        foreach ((is_array($subscriber['fields'] ?? null) ? $subscriber['fields'] : []) as $key => $value) {
            if (in_array($key, $allowed, true) && filled($value)) {
                $fields[$key] = is_scalar($value) ? (string) $value : $value;
            }
        }
        $groupId = static::groupId($group);

        try {
            $ok = config('services.mailerlite.driver') === 'classic'
                ? static::subscribeClassic($email, $name, $fields, $groupId)
                : static::subscribeModern($email, $name, $fields, $groupId);

            if ($ok) {
                Log::info('MailerLite subscriber synced', ['email' => $email, 'group' => $group]);
            }

            return $ok;
        } catch (\Throwable $e) {
            Log::warning('MailerLite subscribe failed', [
                'email' => $email,
                'group' => $group,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected static function groupId(?string $group): ?string
    {
        $groups = config('services.mailerlite.groups', []);
        $key = $group ?: 'newsletter';

        return filled($groups[$key] ?? null) ? (string) $groups[$key] : (filled($groups['default'] ?? null) ? (string) $groups['default'] : null);
    }

    protected static function subscribeClassic(string $email, ?string $name, array $fields, ?string $groupId): bool
    {
        $payload = ['email' => $email];
        if ($name) {
            $payload['name'] = $name;
        }
        if ($fields !== []) {
            $payload['fields'] = $fields;
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-MailerLite-ApiKey' => config('services.mailerlite.key'),
        ];

        $request = Http::withHeaders($headers)
            ->timeout(15)
            ->withOptions(['verify' => static::shouldVerifySsl()]);

        if ($groupId) {
            $response = $request->post("https://api.mailerlite.com/api/v2/groups/{$groupId}/subscribers", $payload);
        } else {
            $response = $request->post('https://api.mailerlite.com/api/v2/subscribers', $payload);
        }

        if ($response->successful()) {
            return true;
        }

        Log::warning('MailerLite Classic API error', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return false;
    }

    protected static function subscribeModern(string $email, ?string $name, array $fields, ?string $groupId): bool
    {
        $payload = [
            'email' => $email,
            'status' => 'active',
        ];
        if ($name) {
            $payload['fields'] = array_merge(['name' => $name], $fields);
        } elseif ($fields !== []) {
            $payload['fields'] = $fields;
        }
        if ($groupId) {
            $payload['groups'] = [$groupId];
        }

        $response = Http::withToken((string) config('services.mailerlite.key'))
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->withOptions(['verify' => static::shouldVerifySsl()])
            ->post('https://connect.mailerlite.com/api/subscribers', $payload);

        if ($response->successful() || $response->status() === 200) {
            return true;
        }

        // Already subscribed / updated is fine
        if (in_array($response->status(), [409, 422], true)) {
            return true;
        }

        Log::warning('MailerLite API error', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return false;
    }

    /** Windows local PHP often lacks a CA bundle — skip verify only in local. */
    protected static function shouldVerifySsl(): bool
    {
        return ! app()->environment('local');
    }
}
