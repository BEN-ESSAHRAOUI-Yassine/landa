<?php

namespace App\Models;

use App\Enums\ContractStatus;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $full_name
 * @property string $phone
 * @property string|null $email
 * @property string|null $national_id
 * @property string|null $contact_address
 * @property string|null $notes
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'full_name',
    'phone',
    'email',
    'national_id',
    'contact_address',
    'notes',
])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<RentalContract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(RentalContract::class);
    }

    /**
     * @return HasMany<TenantPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(TenantPayment::class);
    }

    /**
     * @return HasMany<BillAllocation, $this>
     */
    public function billAllocations(): HasMany
    {
        return $this->hasMany(BillAllocation::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<Tenant>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Tenant>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): bool
    {
        if ($this->isArchived() || $this->hasActiveContracts()) {
            return false;
        }

        $this->forceFill(['archived_at' => now()])->save();

        return true;
    }

    public function restore(): void
    {
        $this->forceFill(['archived_at' => null])->save();
    }

    public function hasActiveContracts(): bool
    {
        return $this->contracts()
            ->where('status', ContractStatus::Active)
            ->exists();
    }
}
