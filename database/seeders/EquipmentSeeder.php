<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Tenda Kapasitas 4 Orang', 'category' => 'Tenda', 'capacity' => 4, 'unit' => 'buah', 'stock' => 6, 'description' => 'Tenda dome kapasitas 4 orang'],
            ['name' => 'Tas Gunung 60L', 'category' => 'Tas', 'capacity' => null, 'unit' => 'buah', 'stock' => 10, 'description' => 'Carrier kapasitas 60 liter'],
            ['name' => 'Kompor Portable', 'category' => 'Masak', 'capacity' => null, 'unit' => 'buah', 'stock' => 8, 'description' => 'Kompor gas portable'],
            ['name' => 'Sleeping Bag', 'category' => 'Tidur', 'capacity' => null, 'unit' => 'buah', 'stock' => 12, 'description' => 'Sleeping bag suhu sedang'],
            ['name' => 'Headlamp', 'category' => 'Penerangan', 'capacity' => null, 'unit' => 'buah', 'stock' => 15, 'description' => 'Lampu kepala rechargeable'],
            ['name' => 'Matras Lipat', 'category' => 'Tidur', 'capacity' => null, 'unit' => 'buah', 'stock' => 12, 'description' => 'Matras lipat ringan'],
        ];

        foreach ($items as $item) {
            Equipment::query()->updateOrCreate(['name' => $item['name']], $item);
        }
    }
}
