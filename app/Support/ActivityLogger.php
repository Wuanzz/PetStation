<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ActivityLogger
{
    /**
     * Sensitive key fragments that must never be persisted into activity_logs.properties.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEY_FRAGMENTS = [
        'password',
        'passwd',
        'secret',
        'token',
        'api_key',
        'apikey',
        'authorization',
        'cookie',
        'credential',
        'private_key',
        'credit_card',
        'card_number',
        'cvv',
        'otp',
        'pin',
    ];

    public static function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null,
        ?string $actorName = null,
        ?string $actorRole = null,
        ?string $ipAddress = null,
    ): ?ActivityLog {
        try {
            $resolvedActor = $actor ?? ($actorName === null ? Auth::user() : null);
            $resolvedName = $actorName
                ?? ($resolvedActor instanceof User ? $resolvedActor->name : 'Hệ thống');
            $resolvedRole = $actorRole
                ?? ($resolvedActor instanceof User ? $resolvedActor->accountRoleKey() : 'system');

            $resolvedIp = $ipAddress;
            if ($resolvedIp === null && app()->bound('request')) {
                $resolvedIp = request()->ip();
            }

            $sanitized = self::sanitizeProperties($properties);

            return ActivityLog::create([
                'user_id' => $resolvedActor instanceof User ? $resolvedActor->getKey() : null,
                'actor_name' => Str::limit(trim($resolvedName) ?: 'Hệ thống', 120, ''),
                'actor_role' => Str::limit(trim($resolvedRole) ?: 'system', 60, ''),
                'action' => Str::limit(trim($action), 100, ''),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject ? $subject->getKey() : null,
                'description' => trim($description),
                'properties' => $sanitized === [] ? null : $sanitized,
                'ip_address' => $resolvedIp ? Str::limit($resolvedIp, 45, '') : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Log::warning('ActivityLogger failed to record audit log', [
                'action' => $action,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    public static function system(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        string $actorName = 'Hệ thống',
        ?string $ipAddress = null,
    ): ?ActivityLog {
        return self::log(
            action: $action,
            description: $description,
            subject: $subject,
            properties: $properties,
            actor: null,
            actorName: $actorName,
            actorRole: 'system',
            ipAddress: $ipAddress,
        );
    }

    /**
     * Recursively remove sensitive keys and redact bearer/apikey secrets from properties.
     *
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function sanitizeProperties(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitiveKey($key)) {
                continue;
            }

            if (is_array($value)) {
                $nested = self::sanitizeProperties($value);
                if ($nested !== [] || $value === []) {
                    $clean[$key] = $nested;
                }
                continue;
            }

            if (is_object($value)) {
                if (method_exists($value, 'toArray')) {
                    $clean[$key] = self::sanitizeProperties($value->toArray());
                } else {
                    $clean[$key] = (string) $value;
                }
                continue;
            }

            if (is_string($value)) {
                $clean[$key] = self::sanitizeStringValue($value);
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $normalized = Str::lower(trim($key));

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private static function sanitizeStringValue(string $value): string
    {
        if (preg_match('/^(?:Bearer|Apikey)\s+\S+/i', trim($value)) === 1) {
            return '[REDACTED]';
        }

        return $value;
    }
}
