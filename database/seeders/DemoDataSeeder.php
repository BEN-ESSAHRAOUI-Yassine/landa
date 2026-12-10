<?php

namespace Database\Seeders;

use App\Enums\BillAllocationMethod;
use App\Enums\ContractStatus;
use App\Enums\PaymentComponentKind;
use App\Enums\PaymentFrequency;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Enums\UtilityMeterStatus;
use App\Enums\UtilityType;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\BillCategory;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\Unit;
use App\Models\UtilityMeter;
use Illuminate\Database\Seeder;

/**
 * Realistic development data for the flexible financial model.
 *
 * This seeder is only called automatically in the local environment. It never
 * creates the owner account.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $alAmal = $this->property('Résidence Al Amal', PropertyType::Building, '12 rue Ibn Battouta, Maârif', 'Casablanca', '20250');
        $villa = $this->property('Villa Bouskoura', PropertyType::House, 'Route de Bouskoura, lot 28', 'Bouskoura', '27182');
        $local = $this->property('Local commercial Maârif', PropertyType::CommercialSpace, '45 boulevard Zerktouni', 'Casablanca', '20100');

        $apartmentOne = $this->unit($alAmal, 'Appartement 1', '1', 450000);
        $apartmentTwo = $this->unit($alAmal, 'Appartement 2', '2', 420000);
        $apartmentThree = $this->unit($alAmal, 'Appartement 3', '3', 380000);
        $apartmentFour = $this->unit($alAmal, 'Appartement 4', '4', 380000);
        $villaUnit = $this->unit($villa, 'Villa entière', null, 1200000);
        $shop = $this->unit($local, 'Local principal', '0', 800000);

        $yassine = $this->tenant('Yassine Benali', '+212 661 111 111', 'yassine@example.test');
        $nadia = $this->tenant('Nadia El Amrani', '+212 662 222 222', 'nadia@example.test');
        $karim = $this->tenant('Karim Tazi', '+212 663 333 333', 'karim@example.test');
        $salma = $this->tenant('Salma Idrissi', '+212 664 444 444', 'salma@example.test');

        $contractOne = $this->contract($apartmentOne, $yassine, 450000, 900000, null, ContractStatus::Active);
        $contractTwo = $this->contract($apartmentTwo, $nadia, 420000, null, 420000, ContractStatus::Active);
        $contractVilla = $this->contract($villaUnit, $karim, 1200000, 2400000, 1000000, ContractStatus::Active);
        $contractShop = $this->contract($shop, $salma, 800000, null, null, ContractStatus::Active);
        $this->contract($apartmentThree, $karim, 380000, null, null, ContractStatus::Completed);

        $this->seedMeters($alAmal, $villa, $apartmentOne, $apartmentTwo, $villaUnit);
        $this->seedPayments($contractOne, $contractTwo, $contractVilla, $contractShop);
        $this->seedBills($alAmal, $villa, $local, $apartmentOne, $apartmentTwo, $villaUnit, $shop, $yassine, $nadia);
    }

    private function property(string $name, PropertyType $type, string $address, string $city, string $postalCode): Property
    {
        return Property::query()->firstOrCreate(
            ['name' => $name],
            [
                'type' => $type,
                'address' => $address,
                'city' => $city,
                'postal_code' => $postalCode,
            ],
        );
    }

    private function unit(Property $property, string $name, ?string $floor, int $rent): Unit
    {
        return Unit::query()->firstOrCreate(
            ['property_id' => $property->id, 'name' => $name],
            ['floor' => $floor, 'monthly_rent' => $rent, 'status' => 'vacant'],
        );
    }

    private function tenant(string $name, string $phone, string $email): Tenant
    {
        return Tenant::query()->firstOrCreate(['full_name' => $name], ['phone' => $phone, 'email' => $email]);
    }

    private function contract(
        Unit $unit,
        Tenant $tenant,
        int $monthlyRent,
        ?int $deposit,
        ?int $agreedPayment,
        ContractStatus $status,
    ): RentalContract {
        return RentalContract::query()->firstOrCreate(
            ['unit_id' => $unit->id, 'tenant_id' => $tenant->id],
            [
                'start_date' => now()->subMonths(4)->startOfMonth(),
                'end_date' => $status === ContractStatus::Completed ? now()->subMonth()->endOfMonth() : null,
                'monthly_rent' => $monthlyRent,
                'deposit' => $deposit,
                'agreed_payment' => $agreedPayment,
                'payment_arrangement' => [
                    ['label' => 'Loyer', 'kind' => 'rent', 'amount' => $monthlyRent, 'included_in_total' => true],
                ],
                'due_day' => 5,
                'payment_frequency' => PaymentFrequency::Monthly,
                'status' => $status,
            ],
        );
    }

    private function seedMeters(Property $alAmal, Property $villa, Unit $apartmentOne, Unit $apartmentTwo, Unit $villaUnit): void
    {
        foreach ([
            [$apartmentOne->property, $apartmentOne, UtilityType::Electricity, 'ELEC-A1'],
            [$apartmentTwo->property, $apartmentTwo, UtilityType::Electricity, 'ELEC-A2'],
            [$villa, $villaUnit, UtilityType::Electricity, 'ELEC-VILLA'],
            [$alAmal, null, UtilityType::Water, 'EAU-ALAMAL'],
            [$villa, $villaUnit, UtilityType::Water, 'EAU-VILLA'],
        ] as [$property, $unit, $type, $identifier]) {
            $meter = UtilityMeter::query()->firstOrCreate(
                ['identifier' => $identifier],
                [
                    'property_id' => $property->id,
                    'utility_type' => $type,
                    'status' => UtilityMeterStatus::Active,
                ],
            );

            if ($unit !== null) {
                $meter->units()->syncWithoutDetaching([$unit->id]);
            }
        }
    }

    private function seedPayments(
        RentalContract $one,
        RentalContract $two,
        RentalContract $villa,
        RentalContract $shop,
    ): void {
        $this->payment($one, 1000000, [
            ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 900000, 'included_in_total' => true],
            ['label' => 'Eau incluse', 'kind' => PaymentComponentKind::Water, 'amount' => 50000, 'included_in_total' => true],
            ['label' => 'Électricité incluse', 'kind' => PaymentComponentKind::Electricity, 'amount' => 50000, 'included_in_total' => true],
        ]);

        $this->payment($two, 420000, [
            ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 420000, 'included_in_total' => true],
        ]);

        $this->payment($villa, 1000000, [
            ['label' => 'Loyer', 'kind' => PaymentComponentKind::Rent, 'amount' => 1000000, 'included_in_total' => true],
        ]);

        $this->payment($shop, 800000, null);
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $components
     */
    private function payment(RentalContract $contract, int $amount, ?array $components): void
    {
        $payment = TenantPayment::query()->firstOrCreate(
            ['reference' => 'DEMO-PAY-'.$contract->id],
            [
                'tenant_id' => $contract->tenant_id,
                'rental_contract_id' => $contract->id,
                'unit_id' => $contract->unit_id,
                'amount' => $amount,
                'payment_date' => now()->subDays(10)->toDateString(),
                'payment_method' => PaymentMethod::Cash,
            ],
        );

        if (! $payment->wasRecentlyCreated) {
            return;
        }

        foreach ($components ?? [] as $index => $component) {
            $payment->components()->create([
                'label' => $component['label'],
                'kind' => $component['kind'],
                'amount' => $component['amount'],
                'included_in_total' => $component['included_in_total'],
                'sort_order' => $index,
            ]);
        }
    }

    private function seedBills(
        Property $alAmal,
        Property $villa,
        Property $local,
        Unit $apartmentOne,
        Unit $apartmentTwo,
        Unit $villaUnit,
        Unit $shop,
        Tenant $yassine,
        Tenant $nadia,
    ): void {
        $categories = [];

        foreach (['Eau', 'Électricité', 'Entretien', 'Internet', 'Nettoyage', 'Charges de copropriété', 'Réparations', 'Autres'] as $name) {
            $categories[$name] = BillCategory::query()->firstOrCreate(
                ['name_key' => BillCategory::normalizeName($name)],
                ['name' => $name],
            );
        }

        $water = $this->bill($categories['Eau'], $alAmal, $apartmentOne, 'Facture d’eau Al Amal', 30000, $apartmentOne);
        $this->allocation($water, $yassine, 15000);

        $electricity = $this->bill($categories['Électricité'], $villa, $villaUnit, 'Facture d’électricité villa', 60000);
        $this->allocation($electricity, $yassine, 20000);

        $this->bill($categories['Entretien'], $alAmal, null, 'Entretien annuel de l’immeuble', 120000);
        $this->bill($categories['Internet'], $local, $shop, 'Abonnement internet du local', 30000);
        $this->bill($categories['Nettoyage'], $villa, $villaUnit, 'Nettoyage de la villa', null);
        $this->bill($categories['Réparations'], $alAmal, $apartmentTwo, 'Réparation plomberie appartement 2', 45000);
    }

    private function bill(BillCategory $category, Property $property, ?Unit $unit, string $title, ?int $amount, ?Unit $readingUnit = null): Bill
    {
        return Bill::query()->firstOrCreate(
            ['title' => $title],
            [
                'bill_category_id' => $category->id,
                'property_id' => $property->id,
                'unit_id' => $unit?->id,
                'supplier' => 'Fournisseur local',
                'amount' => $amount,
                'issue_date' => now()->subDays(20)->toDateString(),
                'due_date' => now()->addDays(10)->toDateString(),
                'consumption' => $readingUnit !== null ? 40 : null,
                'unit_of_measure' => $readingUnit !== null ? 'm³' : null,
                'paid_to_supplier' => false,
            ],
        );
    }

    private function allocation(Bill $bill, Tenant $tenant, int $amount): void
    {
        BillAllocation::query()->firstOrCreate(
            ['bill_id' => $bill->id, 'tenant_id' => $tenant->id],
            ['method' => BillAllocationMethod::Custom, 'amount' => $amount],
        );
    }
}
