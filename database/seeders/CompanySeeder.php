<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();

        Company::create([
            'user_id' => $user->id,
            'name' => 'InvoiceFlow Demo',
            'email' => 'demo@invoiceflow.com',
            'phone' => '08012345678',
            'address' => 'Lagos',
            'currency' => 'USD',
        ]);
    }
}
