<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $auditable_type
 * @property int|null $auditable_id
 * @property string|null $description
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read Model|null $auditable
 */
#[Fillable([
    'user_id',
    'action',
    'auditable_type',
    'auditable_id',
    'description',
    'metadata',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record a sensitive action with the acting owner when available.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $action,
        Model $subject,
        ?string $description = null,
        array $metadata = [],
    ): self {
        $userId = auth()->id();

        return self::create([
            'user_id' => $userId !== null ? (int) $userId : null,
            'action' => $action,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => $subject->getKey(),
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }

    public function label(): string
    {
        if (str_starts_with($this->action, 'meter_reading.') || str_starts_with($this->action, 'utility_payment.')) {
            return __('utilities.audit.actions.'.$this->action);
        }

        if (str_starts_with($this->action, 'expense_category.') || str_starts_with($this->action, 'expense.')) {
            return __('expenses.audit.actions.'.$this->action);
        }

        if (str_starts_with($this->action, 'tenant_payment.')
            || str_starts_with($this->action, 'payment_breakdown.')
            || str_starts_with($this->action, 'bill.')
            || str_starts_with($this->action, 'bill_category.')
            || str_starts_with($this->action, 'bill_allocation.')
            || str_starts_with($this->action, 'allocation_payment.')) {
            return __('payments.audit.actions.'.$this->action);
        }

        if (str_starts_with($this->action, 'document.')) {
            return __('documents.audit.actions.'.$this->action);
        }

        return __('rent.audit.actions.'.$this->action);
    }
}
