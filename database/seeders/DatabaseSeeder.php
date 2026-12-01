<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Usuário de demonstração: senha "password" (padrão da UserFactory).
        User::factory()->admin()->create(['name' => 'Admin Demo', 'email' => 'admin@example.com']);
        User::factory()->create(['name' => 'Vendedor Demo', 'email' => 'vendedor@example.com']); // perfil seller

        Customer::factory(10)->create();
        Product::factory(20)->create();
    }
}
