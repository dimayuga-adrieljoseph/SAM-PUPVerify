<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    /** @var list<string> */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'remember_token',
        'token',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        Request $request,
        string $logCategory,
        string $actionType,
        string $moduleName,
        string $description,
        ?User $user = null,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $explicitUsername = null,
    ): AuditLog {
        $actor = $user ?? $request->user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'username' => $explicitUsername ?? $actor?->email ?? 'system',
            'user_role' => $actor?->role,
            'log_category' => strtoupper($logCategory),
            'action_type' => strtoupper($actionType),
            'module_name' => $moduleName,
            'auditable_type' => $auditable !== null ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => $this->truncate($request->userAgent(), 512),
            'request_url' => $this->truncate($request->fullUrl(), 512),
            'session_id' => $this->truncate($request->header('X-Request-Id'), 100),
            'old_values' => $oldValues !== null ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues !== null ? $this->sanitize($newValues) : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        foreach (self::REDACTED_KEYS as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[REDACTED]';
            }
        }

        return $values;
    }

    private function truncate(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr($value, 0, $maxLength);
    }
}
