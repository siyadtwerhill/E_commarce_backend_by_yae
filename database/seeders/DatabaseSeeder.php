<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory(20)->create();

        $vendorUser = User::updateOrCreate(
            ['email' => 'cow@gmail.com'],
            [
                'name' => 'Ma Ma',
                'password' => Hash::make('123456'),
                'role' => User::ROLE_VENDOR,
            ]
        );

        $vendor = Vendor::updateOrCreate(
            ['user_id' => $vendorUser->id],
            [
                'business_name' => 'Ma Ma Store',
                'status' => Vendor::STATUS_APPROVED,
            ]
        );

        Product::where('vendor_id', $vendor->id)->delete();

        Product::factory(10)->create([
            'vendor_id' => $vendor->id,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }
}
