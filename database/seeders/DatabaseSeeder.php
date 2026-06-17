<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\Inventory;
use App\Models\StockMovement;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Seed Admin User
            $admin = User::updateOrCreate(
                ['email' => 'admin@masman.com'],
                [
                    'name' => 'Admin Masman',
                    'password' => bcrypt('password123'),
                    'role' => 'admin',
                ]
            );

            // 2. Seed Mock Customers
            $customers = [
                [
                    'name' => 'Budi Santoso',
                    'phone' => '081234567890',
                    'email' => 'budi@example.com',
                    'address' => 'Jl. Kebon Jeruk No. 12, Jakarta',
                    'status' => 'active',
                ],
                [
                    'name' => 'Agus Wijaya',
                    'phone' => '081987654321',
                    'email' => 'agus@example.com',
                    'address' => 'Jl. Merdeka Barat No. 88, Jakarta',
                    'status' => 'active',
                ],
                [
                    'name' => 'Siti Aminah',
                    'phone' => '085678901234',
                    'email' => 'siti@example.com',
                    'address' => 'Jl. Sudirman Kav 21, Jakarta',
                    'status' => 'active',
                ],
            ];

            $seededCustomers = [];
            foreach ($customers as $c) {
                $seededCustomers[] = Customer::updateOrCreate(['phone' => $c['phone']], $c);
            }

            // 3. Seed Mock Vehicles
            $vehicles = [
                [
                    'customer_id' => $seededCustomers[0]->id,
                    'type' => 'motorcycle',
                    'brand' => 'Honda',
                    'model' => 'Vario 150',
                    'plate_number' => 'B 1234 ABC',
                ],
                [
                    'customer_id' => $seededCustomers[1]->id,
                    'type' => 'motorcycle',
                    'brand' => 'Yamaha',
                    'model' => 'NMAX 155',
                    'plate_number' => 'B 5678 DEF',
                ],
                [
                    'customer_id' => $seededCustomers[2]->id,
                    'type' => 'motorcycle',
                    'brand' => 'Suzuki',
                    'model' => 'Address',
                    'plate_number' => 'B 9012 GHI',
                ],
            ];

            foreach ($vehicles as $v) {
                Vehicle::updateOrCreate(['plate_number' => $v['plate_number']], $v);
            }

            // 4. Seed Mock Inventory (Spare Parts)
            $parts = [
                [
                    'part_name' => 'Oli Mesin MPX2 800ml',
                    'description' => 'Oli mesin resmi AHM untuk motor matic Honda',
                    'quantity' => 25,
                    'min_stock' => 5,
                    'unit_price' => 55000.00,
                ],
                [
                    'part_name' => 'Kampas Rem Depan Vario 150',
                    'description' => 'Kampas rem depan orisinil untuk Vario 125/150',
                    'quantity' => 15,
                    'min_stock' => 3,
                    'unit_price' => 65000.00,
                ],
                [
                    'part_name' => 'Filter Udara NMAX',
                    'description' => 'Saringan filter udara mesin Yamaha NMAX 155',
                    'quantity' => 10,
                    'min_stock' => 2,
                    'unit_price' => 75000.00,
                ],
                [
                    'part_name' => 'Busi NGK Spark Plug CPR9EA-9',
                    'description' => 'Busi standar berkualitas tinggi untuk motor bebek & matic',
                    'quantity' => 40,
                    'min_stock' => 8,
                    'unit_price' => 25000.00,
                ],
                [
                    'part_name' => 'Aki GS Astra YTZ6V Dry Charge',
                    'description' => 'Aki kering bebas perawatan 12V 5Ah',
                    'quantity' => 8,
                    'min_stock' => 2,
                    'unit_price' => 280000.00,
                ],
                [
                    'part_name' => 'Ban Luar FDR Sport XR Evo 90/80-14',
                    'description' => 'Ban luar tubeless motor matic compound andalan harian',
                    'quantity' => 6,
                    'min_stock' => 2,
                    'unit_price' => 245000.00,
                ],
                [
                    'part_name' => 'V-Belt Kit Honda Vario 125',
                    'description' => 'Paket vanbelt dan roller CVT orisinil Honda',
                    'quantity' => 5,
                    'min_stock' => 2,
                    'unit_price' => 185000.00,
                ],
            ];

            foreach ($parts as $p) {
                $item = Inventory::updateOrCreate(['part_name' => $p['part_name']], $p);

                // Create initial stock movement if it does not have movements yet
                if ($item->stockMovements()->count() === 0 && $item->quantity > 0) {
                    StockMovement::create([
                        'inventory_id' => $item->id,
                        'type' => 'in',
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'user_id' => $admin->id,
                        'notes' => 'Stok awal catalog',
                    ]);
                }
            }
        });
    }
}
