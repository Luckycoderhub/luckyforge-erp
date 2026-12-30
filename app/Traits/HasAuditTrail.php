<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait HasAuditTrail
{
    public static function bootHasAuditTrail(): void
    {
        // 1. Audit Model Creation
        static::created(function (Model $model) {
            $model->recordAuditLog('created', null, $model->sanitizeAuditAttributes($model->getAttributes()));
        });

        // 2. Audit Model Updates & Status Transitions
        static::updating(function (Model $model) {
            $dirty = $model->getDirty();
            $original = $model->getOriginal();

            $oldValues = [];
            $newValues = [];

            foreach ($dirty as $key => $newValue) {
                // Ignore transient or timestamp columns
                if ($model->isIgnoredAuditAttribute($key)) {
                    continue;
                }

                $oldValue = $original[$key] ?? null;

                $formattedOld = $model->formatAuditValue($oldValue);
                $formattedNew = $model->formatAuditValue($newValue);

                // Only record if value actually differs
                if (is_array($formattedOld) || is_array($formattedNew)) {
                    if (json_encode($formattedOld) !== json_encode($formattedNew)) {
                        $oldValues[$key] = $formattedOld;
                        $newValues[$key] = $formattedNew;
                    }
                } elseif ((string) $formattedOld !== (string) $formattedNew) {
                    $oldValues[$key] = $formattedOld;
                    $newValues[$key] = $formattedNew;
                }
            }

            if (! empty($newValues)) {
                $action = array_key_exists('status', $newValues) ? 'status_changed' : 'updated';
                $model->recordAuditLog($action, $oldValues, $newValues);
            }
        });

        // 3. Audit Model Deletion
        static::deleted(function (Model $model) {
            $model->recordAuditLog('deleted', $model->sanitizeAuditAttributes($model->getOriginal()), null);
        });
    }

    /**
     * Relationship to retrieve audit records for this model.
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('id');
    }

    /**
     * Persist an immutable audit log row.
     */
    protected function recordAuditLog(string $action, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => get_class($this),
            'auditable_id' => $this->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Attributes ignored during audit tracking.
     */
    protected function isIgnoredAuditAttribute(string $key): bool
    {
        $ignored = ['updated_at', 'created_at', 'remember_token', 'password'];

        return in_array($key, $ignored, true);
    }

    /**
     * Strip sensitive or ignored attributes and normalize values.
     */
    protected function sanitizeAuditAttributes(array $attributes): array
    {
        foreach (['password', 'remember_token', 'updated_at'] as $ignored) {
            unset($attributes[$ignored]);
        }

        foreach ($attributes as $key => $val) {
            $attributes[$key] = $this->formatAuditValue($val);
        }

        return $attributes;
    }

    /**
     * Normalize scalars, enums, dates, etc. for json storage and comparison.
     */
    protected function formatAuditValue(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if ($value instanceof \UnitEnum) {
            return $value->name;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return $value;
    }
}
