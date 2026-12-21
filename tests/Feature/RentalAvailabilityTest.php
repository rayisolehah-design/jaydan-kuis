<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RentalAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_overlapping_rental_cannot_exceed_available_stock(): void
    {
        $equipment = Equipment::create([
            'name' => 'Tenda 4 Orang',
            'category' => 'Tenda',
            'capacity' => 4,
            'unit' => 'buah',
            'stock' => 2,
        ]);
        $service = app(RentalService::class);
        $data = [
            'renter_name' => 'Budi',
            'phone' => '081234',
            'pickup_date' => '2026-12-20',
            'return_date' => '2026-12-23',
            'items' => [['equipment_id' => $equipment->id, 'quantity' => 2]],
        ];

        $service->create($data);

        $this->expectException(ValidationException::class);
        $service->create([
            ...$data,
            'renter_name' => 'Andi',
            'phone' => '081235',
            'items' => [['equipment_id' => $equipment->id, 'quantity' => 1]],
        ]);
    }

    public function test_cancellation_changes_status_and_preserves_rental(): void
    {
        $equipment = Equipment::create([
            'name' => 'Kompor',
            'category' => 'Masak',
            'unit' => 'buah',
            'stock' => 3,
        ]);
        $service = app(RentalService::class);
        $rental = $service->create([
            'renter_name' => 'Budi',
            'phone' => '081234',
            'pickup_date' => '2026-12-20',
            'return_date' => '2026-12-23',
            'items' => [['equipment_id' => $equipment->id, 'quantity' => 1]],
        ]);

        $service->changeStatus($rental, 'batal');

        $this->assertDatabaseHas('rentals', ['id' => $rental->id, 'status' => 'batal']);
        $this->assertTrue(Rental::query()->whereKey($rental->id)->exists());
    }
}
