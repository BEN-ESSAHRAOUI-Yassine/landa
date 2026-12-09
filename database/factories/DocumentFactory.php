<?php

namespace Database\Factories;

use App\Enums\DocumentCategory;
use App\Models\Document;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $stored = Str::uuid()->toString().'.pdf';

        return [
            'category' => DocumentCategory::Other,
            'original_filename' => 'document.pdf',
            'stored_filename' => $stored,
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'disk' => 'local',
            'path' => 'documents/'.$stored,
            'description' => null,
            'property_id' => null,
            'unit_id' => null,
            'tenant_id' => null,
            'rental_contract_id' => null,
            'rent_charge_id' => null,
            'rent_payment_id' => null,
            'utility_bill_id' => null,
            'utility_payment_id' => null,
            'expense_id' => null,
            'meter_reading_id' => null,
            'uploaded_at' => now(),
        ];
    }

    public function forProperty(Property $property): static
    {
        return $this->state(fn (array $attributes): array => [
            'property_id' => $property->id,
        ]);
    }

    public function image(): static
    {
        $stored = Str::uuid()->toString().'.jpg';

        return $this->state(fn (array $attributes): array => [
            'original_filename' => 'photo.jpg',
            'stored_filename' => $stored,
            'mime_type' => 'image/jpeg',
            'path' => 'documents/'.$stored,
            'category' => DocumentCategory::PropertyPhoto,
        ]);
    }

    public function ofCategory(DocumentCategory $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => $category,
        ]);
    }
}
