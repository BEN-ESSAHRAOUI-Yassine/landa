<?php

namespace Database\Seeders;

use App\Enums\ContractStatus;
use App\Enums\PaymentFrequency;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UtilityBill;
use App\Models\UtilityMeter;
use App\Services\MeterReadingRecorder;
use App\Services\RentChargeGenerator;
use App\Services\RentPaymentRecorder;
use App\Services\UtilityPaymentRecorder;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

/**
 * Realistic development data for the core entities.
 *
 * This seeder is only called automatically in the local environment. It
 * never creates the owner account, which must be created explicitly with
 * `php artisan app:create-owner`.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $alAmal = $this->property(
            name: 'Résidence Al Amal',
            type: PropertyType::Building,
            address: '12 rue Ibn Battouta, Maârif',
            city: 'Casablanca',
            postalCode: '20250',
            description: 'Immeuble de quatre appartements proche du centre-ville.',
        );

        $villa = $this->property(
            name: 'Villa Bouskoura',
            type: PropertyType::House,
            address: 'Route de Bouskoura, lot 28',
            city: 'Casablanca',
            postalCode: '27182',
            description: 'Villa avec jardin, louée en entier.',
        );

        $local = $this->property(
            name: 'Local commercial Maârif',
            type: PropertyType::CommercialSpace,
            address: '45 boulevard Zerktouni',
            city: 'Casablanca',
            postalCode: '20100',
            description: 'Local commercial en rez-de-chaussée.',
        );

        $apartmentOne = $this->unit($alAmal, 'Appartement 1', '1', 450000, 'Appartement lumineux de 85 m².');
        $apartmentTwo = $this->unit($alAmal, 'Appartement 2', '2', 520000, 'Appartement de 95 m² avec balcon.');
        $apartmentThree = $this->unit($alAmal, 'Appartement 3', '3', 380000, 'Appartement de 70 m².');
        $apartmentFour = $this->unit($alAmal, 'Appartement 4', '4', 410000, 'Appartement de 75 m², actuellement vacant.');
        $villaUnit = $this->unit($villa, 'Villa entière', null, 1200000, 'Villa de 220 m² avec jardin.');
        $shop = $this->unit($local, 'Local principal', '0', 800000, 'Surface commerciale de 60 m².');

        $yassine = $this->tenant('Yassine El Amrani', '+212661234567', 'yassine.elamrani@example.com', 'Contact principal');
        $salma = $this->tenant('Salma Benali', '+212662345678', 'salma.benali@example.com');
        $karim = $this->tenant('Karim Haddad', '+212663456789', null, 'Ancien locataire');
        $nadia = $this->tenant('Nadia Cherkaoui', '+212664567890', 'nadia.cherkaoui@example.com');

        $apartmentOneContract = $this->contract($apartmentOne, $yassine, '2024-09-01', null, 450000, 900000, ContractStatus::Active);
        $apartmentTwoContract = $this->contract($apartmentTwo, $salma, '2025-01-15', null, 520000, 1040000, ContractStatus::Active, 20);
        $this->contract($apartmentThree, $karim, '2023-06-01', '2024-05-31', 380000, null, ContractStatus::Completed);
        $villaContract = $this->contract($villaUnit, $nadia, '2025-03-01', null, 1200000, 2400000, ContractStatus::Active);
        $this->contract($shop, $yassine, now()->addMonth()->startOfMonth()->toDateString(), null, 800000, null, ContractStatus::Draft);

        $apartmentFour->syncStatusFromContracts();
        $shop->syncStatusFromContracts();

        $this->seedRent($apartmentOneContract, $apartmentTwoContract, $villaContract);
        $this->seedUtilities($alAmal, $villa, $apartmentOne, $apartmentTwo, $villaUnit);
        $this->seedExpenses($alAmal, $villa, $local, $apartmentOne, $apartmentThree, $villaUnit, $shop);
    }

    private function seedRent(
        RentalContract $apartmentOneContract,
        RentalContract $apartmentTwoContract,
        RentalContract $villaContract,
    ): void {
        $generator = app(RentChargeGenerator::class);

        foreach ([2, 1, 0] as $monthsAgo) {
            $generator->generate(now()->subMonths($monthsAgo)->startOfMonth());
        }

        foreach ([2, 1, 0] as $monthsAgo) {
            $this->payRent($apartmentOneContract, $monthsAgo, 'full', PaymentMethod::Cash);
        }

        foreach ([2, 1] as $monthsAgo) {
            $this->payRent($apartmentTwoContract, $monthsAgo, 'full', PaymentMethod::BankTransfer);
        }

        $this->payRent($apartmentTwoContract, 0, [260000, 150000], PaymentMethod::BankTransfer);

        foreach ([2, 1] as $monthsAgo) {
            $this->payRent($villaContract, $monthsAgo, 'full', PaymentMethod::Cheque);
        }
    }

    /**
     * @param  'full'|array<int, int>  $amounts
     */
    private function payRent(
        RentalContract $contract,
        int $monthsAgo,
        string|array $amounts,
        PaymentMethod $method,
    ): void {
        $month = now()->subMonths($monthsAgo)->startOfMonth();

        $charge = RentCharge::query()
            ->where('rental_contract_id', $contract->id)
            ->whereDate('billing_month', $month->toDateString())
            ->first();

        if ($charge === null || $charge->payments()->exists()) {
            return;
        }

        if ($amounts === 'full') {
            $amounts = [$charge->expected_amount_centimes];
        }

        $recorder = app(RentPaymentRecorder::class);
        $paymentDate = $charge->due_date->isFuture() ? today() : $charge->due_date;

        foreach ($amounts as $amount) {
            $recorder->record($charge, [
                'payment_date' => $paymentDate->toDateString(),
                'amount_centimes' => $amount,
                'payment_method' => $method,
                'reference' => null,
                'notes' => null,
            ]);
        }
    }

    private function seedUtilities(
        Property $alAmal,
        Property $villa,
        Unit $apartmentOne,
        Unit $apartmentTwo,
        Unit $villaUnit,
    ): void {
        $specs = [
            [
                'meter' => $this->meter($apartmentOne->property, $apartmentOne, UtilityType::Electricity, 'ELEC-A1', 'Compteur électrique appartement 1'),
                'base' => 12500.0,
                'monthly' => 320.0,
                'amount' => 52000,
                'unknown_current' => false,
            ],
            [
                'meter' => $this->meter($apartmentTwo->property, $apartmentTwo, UtilityType::Electricity, 'ELEC-A2', 'Compteur électrique appartement 2'),
                'base' => 18400.0,
                'monthly' => 280.0,
                'amount' => 47000,
                'unknown_current' => false,
            ],
            [
                'meter' => $this->meter($villa, $villaUnit, UtilityType::Electricity, 'ELEC-VILLA', 'Compteur électrique de la villa'),
                'base' => 42000.0,
                'monthly' => 610.0,
                'amount' => 89000,
                'unknown_current' => true,
            ],
            [
                'meter' => $this->meter($alAmal, null, UtilityType::Water, 'WATER-ALAMAL', 'Compteur d’eau de la résidence'),
                'base' => 6200.0,
                'monthly' => 48.0,
                'amount' => 21000,
                'unknown_current' => false,
            ],
            [
                'meter' => $this->meter($villa, null, UtilityType::Water, 'WATER-VILLA', 'Compteur d’eau de la villa'),
                'base' => 3100.0,
                'monthly' => 36.0,
                'amount' => 15000,
                'unknown_current' => false,
            ],
        ];

        foreach ($specs as $index => $spec) {
            /** @var UtilityMeter $meter */
            $meter = $spec['meter'];

            foreach ([3, 2, 1, 0] as $step => $monthsAgo) {
                $date = now()->subMonths($monthsAgo)->startOfMonth()->addDays(2);

                $this->reading($meter, $date->toDateString(), $spec['base'] + $spec['monthly'] * $step);
            }

            $previous = $this->utilityBill($meter, now()->subMonth(), $spec['amount'], false);
            $this->payBill($previous, (int) $previous->amount_centimes, PaymentMethod::BankTransfer);

            $current = $this->utilityBill($meter, now(), $spec['amount'], $spec['unknown_current']);

            if ($index === 0) {
                $this->payBill($current, intdiv((int) $current->amount_centimes, 2), PaymentMethod::Cash);
            } elseif ($index === 3) {
                $this->payBill($current, (int) $current->amount_centimes, PaymentMethod::Cash);
            }
        }
    }

    private function seedExpenses(
        Property $alAmal,
        Property $villa,
        Property $local,
        Unit $apartmentOne,
        Unit $apartmentThree,
        Unit $villaUnit,
        Unit $shop,
    ): void {
        $categories = [];

        foreach ([
            'Maintenance',
            'Réparations',
            'Plomberie',
            'Réparations électriques',
            'Peinture',
            'Nettoyage',
            'Charges de syndic',
            'Assurance',
            'Taxes',
            'Sécurité',
            'Jardinage',
            'Internet',
            'Autres',
        ] as $name) {
            $categories[$name] = $this->expenseCategory($name);
        }

        $lastMonth = now()->subMonth()->startOfMonth();
        $thisMonth = now()->startOfMonth();

        $this->expense([
            'property_id' => $alAmal->id,
            'unit_id' => $apartmentOne->id,
            'expense_category_id' => $categories['Plomberie']->id,
            'description' => 'Réparation de la plomberie de l’appartement 1',
            'amount_centimes' => 85000,
            'expense_date' => $lastMonth->copy()->addDays(8)->toDateString(),
            'is_paid' => true,
            'payment_date' => $lastMonth->copy()->addDays(8)->toDateString(),
            'payment_method' => PaymentMethod::Cash,
            'payment_reference' => null,
            'notes' => 'Remplacement d’un siphon et d’un robinet.',
        ]);

        $this->expense([
            'property_id' => $alAmal->id,
            'unit_id' => null,
            'expense_category_id' => $categories['Charges de syndic']->id,
            'description' => 'Charges de syndic de la résidence Al Amal',
            'amount_centimes' => 120000,
            'expense_date' => $thisMonth->copy()->addDays(3)->toDateString(),
            'is_paid' => false,
            'payment_date' => null,
            'payment_method' => null,
            'payment_reference' => null,
            'notes' => null,
        ]);

        $this->expense([
            'property_id' => $alAmal->id,
            'unit_id' => $apartmentThree->id,
            'expense_category_id' => $categories['Peinture']->id,
            'description' => 'Peinture de l’appartement 3',
            'amount_centimes' => null,
            'expense_date' => $lastMonth->copy()->addDays(12)->toDateString(),
            'is_paid' => true,
            'payment_date' => $lastMonth->copy()->addDays(12)->toDateString(),
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_reference' => 'VIR-PEINTURE-03',
            'notes' => 'Devis en attente de facture définitive.',
        ]);

        $this->expense([
            'property_id' => $villa->id,
            'unit_id' => $villaUnit->id,
            'expense_category_id' => $categories['Jardinage']->id,
            'description' => 'Entretien du jardin de la villa',
            'amount_centimes' => 40000,
            'expense_date' => $thisMonth->copy()->addDays(5)->toDateString(),
            'is_paid' => false,
            'payment_date' => null,
            'payment_method' => null,
            'payment_reference' => null,
            'notes' => null,
        ]);

        $this->expense([
            'property_id' => $villa->id,
            'unit_id' => null,
            'expense_category_id' => $categories['Assurance']->id,
            'description' => 'Assurance annuelle de la villa',
            'amount_centimes' => null,
            'expense_date' => $thisMonth->copy()->addDays(1)->toDateString(),
            'is_paid' => false,
            'payment_date' => null,
            'payment_method' => null,
            'payment_reference' => null,
            'notes' => 'Prime à confirmer avec l’assureur.',
        ]);

        $this->expense([
            'property_id' => $local->id,
            'unit_id' => $shop->id,
            'expense_category_id' => $categories['Internet']->id,
            'description' => 'Abonnement internet du local commercial',
            'amount_centimes' => 30000,
            'expense_date' => $lastMonth->copy()->addDays(2)->toDateString(),
            'is_paid' => true,
            'payment_date' => $lastMonth->copy()->addDays(2)->toDateString(),
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_reference' => 'NET-2026-11',
            'notes' => null,
        ]);
    }

    private function expenseCategory(string $name): ExpenseCategory
    {
        return ExpenseCategory::query()->firstOrCreate(
            ['name_key' => ExpenseCategory::normalizeName($name)],
            ['name' => $name],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function expense(array $attributes): Expense
    {
        return Expense::query()->firstOrCreate(
            ['description' => $attributes['description']],
            $attributes,
        );
    }

    private function meter(
        Property $property,
        ?Unit $unit,
        UtilityType $type,
        string $identifier,
        string $description,
    ): UtilityMeter {
        return UtilityMeter::query()->firstOrCreate(
            ['identifier' => $identifier],
            [
                'property_id' => $property->id,
                'unit_id' => $unit?->id,
                'utility_type' => $type,
                'description' => $description,
                'installed_on' => now()->subYears(2)->startOfMonth()->toDateString(),
                'status' => UtilityMeterStatus::Active,
                'notes' => null,
            ],
        );
    }

    private function reading(UtilityMeter $meter, string $date, float $value): void
    {
        if ($meter->readings()->whereDate('reading_date', $date)->exists()) {
            return;
        }

        app(MeterReadingRecorder::class)->record($meter, [
            'reading_date' => $date,
            'reading_value' => $value,
        ]);
    }

    private function utilityBill(UtilityMeter $meter, CarbonInterface $month, int $amount, bool $unknown): UtilityBill
    {
        $invoice = $meter->identifier.'-'.$month->format('Ym');

        return UtilityBill::query()->firstOrCreate(
            ['invoice_number' => $invoice],
            [
                'property_id' => $meter->property_id,
                'unit_id' => $meter->unit_id,
                'utility_meter_id' => $meter->id,
                'utility_type' => $meter->utility_type,
                'period_start' => $month->copy()->startOfMonth()->toDateString(),
                'period_end' => $month->copy()->endOfMonth()->toDateString(),
                'issue_date' => $month->copy()->endOfMonth()->toDateString(),
                'due_date' => $month->copy()->startOfMonth()->addDays(14)->toDateString(),
                'consumption' => $meter->utility_type === UtilityType::Electricity ? 320 : 18,
                'amount_centimes' => $unknown ? null : $amount,
                'fees_centimes' => 1200,
                'notes' => null,
            ],
        );
    }

    private function payBill(UtilityBill $bill, int $amount, PaymentMethod $method): void
    {
        if ($bill->amount_centimes === null || $amount <= 0 || $bill->payments()->exists()) {
            return;
        }

        app(UtilityPaymentRecorder::class)->record($bill, [
            'payment_date' => today()->toDateString(),
            'amount_centimes' => $amount,
            'payment_method' => $method,
            'reference' => null,
            'notes' => null,
        ]);
    }

    private function property(
        string $name,
        PropertyType $type,
        string $address,
        string $city,
        string $postalCode,
        string $description,
    ): Property {
        return Property::query()->firstOrCreate(
            ['name' => $name],
            [
                'type' => $type,
                'address' => $address,
                'city' => $city,
                'postal_code' => $postalCode,
                'description' => $description,
            ],
        );
    }

    private function unit(
        Property $property,
        string $name,
        ?string $floor,
        int $monthlyRentCentimes,
        string $description,
    ): Unit {
        return Unit::query()->firstOrCreate(
            [
                'property_id' => $property->id,
                'name' => $name,
            ],
            [
                'floor' => $floor,
                'monthly_rent_centimes' => $monthlyRentCentimes,
                'description' => $description,
            ],
        );
    }

    private function tenant(string $fullName, string $phone, ?string $email, ?string $notes = null): Tenant
    {
        return Tenant::query()->firstOrCreate(
            ['phone' => $phone],
            [
                'full_name' => $fullName,
                'email' => $email,
                'notes' => $notes,
            ],
        );
    }

    private function contract(
        Unit $unit,
        Tenant $tenant,
        string $startDate,
        ?string $endDate,
        int $monthlyRentCentimes,
        ?int $depositCentimes,
        ContractStatus $status,
        int $dueDay = 5,
    ): RentalContract {
        $existing = RentalContract::query()
            ->where('unit_id', $unit->id)
            ->where('tenant_id', $tenant->id)
            ->whereDate('start_date', $startDate)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return RentalContract::create([
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'monthly_rent_centimes' => $monthlyRentCentimes,
            'deposit_centimes' => $depositCentimes,
            'due_day' => $dueDay,
            'payment_frequency' => PaymentFrequency::Monthly,
            'status' => $status,
            'overlap_confirmed' => false,
        ]);
    }
}
