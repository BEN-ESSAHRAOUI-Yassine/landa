<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Models\AuditLog;
use App\Models\RentalContract;
use App\Models\RentCharge;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Generates monthly rent charges for active contracts.
 *
 * A charge snapshots the contract rent at generation time and is unique per
 * contract and billing month, so historical amounts never change when the
 * contract rent is later revised.
 */
final class RentChargeGenerator
{
    public const REASON_ALREADY_GENERATED = 'already_generated';

    public const REASON_NOT_ACTIVE = 'not_active';

    public const REASON_NOT_COVERING = 'not_covering';

    /**
     * @return array{
     *     month: Carbon,
     *     rows: array<int, array{contract: RentalContract, existing: RentCharge|null, reason: string|null}>,
     *     creatable: int,
     *     skipped: int
     * }
     */
    public function preview(CarbonInterface $month, ?int $propertyId = null, ?int $contractId = null): array
    {
        $month = Carbon::instance($month)->startOfMonth();
        $contracts = $this->candidates($month, $propertyId, $contractId);
        $existing = $this->existingCharges($month, $contracts);

        $rows = [];
        $creatable = 0;
        $skipped = 0;

        foreach ($contracts as $contract) {
            $charge = $existing->get($contract->id);
            $reason = $this->skipReason($contract, $month, $charge);

            $rows[] = [
                'contract' => $contract,
                'existing' => $charge,
                'reason' => $reason,
            ];

            $reason === null ? $creatable++ : $skipped++;
        }

        return [
            'month' => $month,
            'rows' => $rows,
            'creatable' => $creatable,
            'skipped' => $skipped,
        ];
    }

    /**
     * @return array{
     *     month: Carbon,
     *     created: int,
     *     skipped: int,
     *     rows: array<int, array{contract: RentalContract, created: bool, reason: string|null}>
     * }
     */
    public function generate(CarbonInterface $month, ?int $propertyId = null, ?int $contractId = null): array
    {
        $month = Carbon::instance($month)->startOfMonth();

        return DB::transaction(function () use ($month, $propertyId, $contractId): array {
            $preview = $this->preview($month, $propertyId, $contractId);

            $rows = [];
            $created = 0;

            foreach ($preview['rows'] as $row) {
                if ($row['reason'] !== null) {
                    $rows[] = [
                        'contract' => $row['contract'],
                        'created' => false,
                        'reason' => $row['reason'],
                    ];

                    continue;
                }

                $charge = $this->createCharge($row['contract'], $month);

                if ($charge === null) {
                    $rows[] = [
                        'contract' => $row['contract'],
                        'created' => false,
                        'reason' => self::REASON_ALREADY_GENERATED,
                    ];

                    continue;
                }

                $created++;

                $rows[] = [
                    'contract' => $row['contract'],
                    'created' => true,
                    'reason' => null,
                ];
            }

            return [
                'month' => $month,
                'created' => $created,
                'skipped' => count($rows) - $created,
                'rows' => $rows,
            ];
        });
    }

    /**
     * @return Collection<int, RentalContract>
     */
    private function candidates(Carbon $month, ?int $propertyId, ?int $contractId): Collection
    {
        if ($contractId !== null) {
            $contract = RentalContract::query()
                ->with(['unit.property', 'tenant'])
                ->find($contractId);

            return new Collection($contract !== null ? [$contract] : []);
        }

        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        return RentalContract::query()
            ->where('status', ContractStatus::Active)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->where(function ($query) use ($start): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $start->toDateString());
            })
            ->when($propertyId !== null, fn ($query) => $query
                ->whereHas('unit', fn ($query) => $query->where('property_id', $propertyId)))
            ->with(['unit.property', 'tenant'])
            ->orderBy('start_date')
            ->get();
    }

    /**
     * @param  Collection<int, RentalContract>  $contracts
     * @return Collection<int, RentCharge>
     */
    private function existingCharges(Carbon $month, Collection $contracts): Collection
    {
        return RentCharge::query()
            ->whereIn('rental_contract_id', $contracts->modelKeys())
            ->whereDate('billing_month', $month->toDateString())
            ->get()
            ->keyBy('rental_contract_id');
    }

    private function skipReason(RentalContract $contract, Carbon $month, ?RentCharge $existing): ?string
    {
        if ($contract->status !== ContractStatus::Active) {
            return self::REASON_NOT_ACTIVE;
        }

        if (! $this->coversMonth($contract, $month)) {
            return self::REASON_NOT_COVERING;
        }

        if ($existing !== null) {
            return self::REASON_ALREADY_GENERATED;
        }

        return null;
    }

    private function coversMonth(RentalContract $contract, Carbon $month): bool
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        return $contract->start_date->lessThanOrEqualTo($end)
            && ($contract->end_date === null || $contract->end_date->greaterThanOrEqualTo($start));
    }

    private function createCharge(RentalContract $contract, Carbon $month): ?RentCharge
    {
        $dueDay = max(1, min(28, $contract->due_day));

        $charge = RentCharge::query()->firstOrCreate(
            [
                'rental_contract_id' => $contract->id,
                'billing_month' => $month->copy()->startOfMonth(),
            ],
            [
                'due_date' => $month->copy()->addDays($dueDay - 1)->toDateString(),
                'expected_amount_centimes' => $contract->monthly_rent_centimes,
            ],
        );

        if (! $charge->wasRecentlyCreated) {
            return null;
        }

        AuditLog::record('rent_charge.generated', $charge, null, [
            'rental_contract_id' => $contract->id,
            'billing_month' => $month->toDateString(),
            'expected_amount_centimes' => $contract->monthly_rent_centimes,
        ]);

        return $charge;
    }
}
