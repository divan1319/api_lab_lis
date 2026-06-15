<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SecretariaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

            $user1 = User::create([
                'name' => 'Sandra Gomez',
                'email' => 'sandra@test.com',
                'password' => Hash::make('password')
            ]);

            $user2 = User::create([
                'name' => 'Juan Rodriguez',
                'email' => 'juan.rodriguez@test.com',
                'password' => Hash::make('password')
            ]);

            $user1->roles()->attach(3);
            $user2->roles()->attach(3);

    }
}
