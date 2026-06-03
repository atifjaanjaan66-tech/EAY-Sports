<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        \App\Models\Admin::updateOrCreate([
            'email' => 'admin@gmail.com',
        ], [
            'name' => 'Admin User',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
        ]);

        $this->call([
            AreaSeeder::class,
            DealerSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            ShowcaseVideoSeeder::class,
            HomeCategorySeeder::class,
        ]);
    }

}
