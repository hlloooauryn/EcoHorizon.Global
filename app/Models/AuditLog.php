<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'description',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shortAuditableLabel(): string
    {
        if (empty($this->auditable_type)) {
            return 'System';
        }

        return class_basename($this->auditable_type) . ' #' . ($this->auditable_id ?? '?');
    }

    /**
     * Build clean field-level before/after diff rows excluding sensitive or noisy fields.
     *
     * @return array<int, array{field: string, old: mixed, new: mixed}>
     */
    public function sanitizedDiffRows(): array
    {
        $ignored = ['password', 'remember_token', 'updated_at', 'created_at', 'email_verified_at'];
        $old = is_array($this->old_values) ? $this->old_values : [];
        $new = is_array($this->new_values) ? $this->new_values : [];

        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $rows = [];

        foreach ($keys as $key) {
            if (in_array($key, $ignored, true)) {
                continue;
            }
            $oldVal = $old[$key] ?? null;
            $newVal = $new[$key] ?? null;
            if (!empty($old) && !empty($new) && $oldVal === $newVal) {
                continue;
            }
            $rows[] = [
                'field' => (string) $key,
                'old' => is_array($oldVal) ? json_encode($oldVal) : $oldVal,
                'new' => is_array($newVal) ? json_encode($newVal) : $newVal,
            ];
        }

        return $rows;
    }

    public static function log(
        string $action,
        Model $auditable,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): self {
        return self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => get_class($auditable),
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
