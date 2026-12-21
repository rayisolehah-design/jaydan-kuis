<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Rental;
use App\Models\RentalItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalService
{
    public function create(array $data): Rental
    {
        return DB::transaction(function () use ($data) {
            $this->validateAvailability($data['pickup_date'], $data['return_date'], $data['items']);

            $rental = Rental::create([
                'renter_name' => $data['renter_name'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'pickup_date' => $data['pickup_date'],
                'return_date' => $data['return_date'],
                'notes' => $data['notes'] ?? null,
                'status' => 'dipesan',
            ]);

            $rental->items()->createMany($data['items']);

            return $rental->load('items.equipment');
        });
    }

    public function update(Rental $rental, array $data): Rental
    {
        return DB::transaction(function () use ($rental, $data) {
            $lockedRental = Rental::query()->lockForUpdate()->findOrFail($rental->id);
            $this->validateAvailability(
                $data['pickup_date'],
                $data['return_date'],
                $data['items'],
                $lockedRental->id
            );

            $lockedRental->update([
                'renter_name' => $data['renter_name'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'pickup_date' => $data['pickup_date'],
                'return_date' => $data['return_date'],
                'notes' => $data['notes'] ?? null,
            ]);
            $requestedIds = collect($data['items'])->pluck('equipment_id');
            RentalItem::query()
                ->where('rental_id', $lockedRental->id)
                ->whereNotIn('equipment_id', $requestedIds)
                ->update(['active' => false]);

            foreach ($data['items'] as $item) {
                RentalItem::query()->updateOrCreate(
                    [
                        'rental_id' => $lockedRental->id,
                        'equipment_id' => $item['equipment_id'],
                    ],
                    [
                        'quantity' => $item['quantity'],
                        'active' => true,
                    ]
                );
            }

            return $lockedRental->load('items.equipment');
        });
    }

    private function validateAvailability(
        string $pickupDate,
        string $returnDate,
        array $items,
        ?int $excludedRentalId = null
    ): void {
        $equipmentIds = collect($items)->pluck('equipment_id')->unique();
        $equipment = Equipment::query()
            ->whereIn('id', $equipmentIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $equipmentItem = $equipment->get($item['equipment_id']);
            if (! $equipmentItem) {
                throw ValidationException::withMessages([
                    'items' => ['Alat tidak ditemukan.'],
                ]);
            }

            $rentalIds = DB::table('rentals')
                ->whereIn('status', ['dipesan', 'diambil'])
                ->where('pickup_date', '<=', $returnDate)
                ->where('return_date', '>=', $pickupDate)
                ->when($excludedRentalId, fn ($query) => $query->where('id', '!=', $excludedRentalId))
                ->lockForUpdate()
                ->pluck('id');

            $used = DB::table('rental_items')
                ->join('rentals', 'rentals.id', '=', 'rental_items.rental_id')
                ->where('rental_items.equipment_id', $item['equipment_id'])
                ->where('rental_items.active', true)
                ->whereIn('rentals.id', $rentalIds)
                ->sum('rental_items.quantity');

            $available = $equipmentItem->stock - (int) $used;
            if ($item['quantity'] > $available) {
                throw ValidationException::withMessages([
                    'items' => ["{$equipmentItem->name} hanya tersedia {$available} {$equipmentItem->unit} pada rentang tanggal tersebut."],
                ]);
            }
        }
    }

    public function availableEquipment(string $pickupDate, string $returnDate): array
    {
        $equipment = Equipment::query()->orderBy('name')->get();

        return $equipment->map(function (Equipment $item) use ($pickupDate, $returnDate) {
            $used = DB::table('rental_items')
                ->join('rentals', 'rentals.id', '=', 'rental_items.rental_id')
                ->where('rental_items.equipment_id', $item->id)
                ->where('rental_items.active', true)
                ->whereIn('rentals.status', ['dipesan', 'diambil'])
                ->where('rentals.pickup_date', '<=', $returnDate)
                ->where('rentals.return_date', '>=', $pickupDate)
                ->sum('rental_items.quantity');

            return [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category,
                'capacity' => $item->capacity,
                'unit' => $item->unit,
                'stock' => $item->stock,
                'available' => max(0, $item->stock - (int) $used),
            ];
        })->filter(fn (array $item) => $item['available'] > 0)->values()->all();
    }

    public function changeStatus(Rental $rental, string $status): Rental
    {
        return DB::transaction(function () use ($rental, $status) {
            $locked = Rental::query()->lockForUpdate()->findOrFail($rental->id);
            $locked->status = $status;
            if ($status === 'kembali') {
                $locked->returned_at = now();
            } else {
                $locked->returned_at = null;
            }
            $locked->save();

            return $locked->load('items.equipment');
        });
    }

    public function pendingReturns(): array
    {
        $today = Carbon::today();

        return Rental::query()
            ->whereIn('status', ['dipesan', 'diambil'])
            ->with('items.equipment')
            ->orderByRaw(
                "CASE WHEN status = 'diambil' AND return_date < ? THEN 0 ELSE 1 END",
                [$today->toDateString()]
            )
            ->orderBy('return_date')
            ->get()
            ->all();
    }

    public function historyByPhone(string $phone): array
    {
        $rentals = Rental::query()
            ->where('phone', $phone)
            ->with('items.equipment')
            ->orderByDesc('created_at')
            ->get();

        $lateCount = $rentals->filter(function (Rental $rental) {
            return ($rental->returned_at && $rental->returned_at->toDateString() > $rental->return_date->toDateString())
                || ($rental->status === 'diambil' && $rental->return_date->lt(Carbon::today()));
        })->count();

        return [
            'summary' => [
                'late_count' => $lateCount,
                'cancelled_count' => $rentals->where('status', 'batal')->count(),
            ],
            'rentals' => $rentals,
        ];
    }
}
