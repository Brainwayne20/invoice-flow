<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Client;
use App\Models\Company;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();
        $client = Client::first();

        Invoice::create([
            'company_id' => $company->id,
            'client_id' => $client->id,
            'invoice_number' => 'INV-1001',
            'issue_date' => now(),
            'due_date' => now()->addDays(7),
            'status' => 'draft',
            'subtotal' => 1000,
            'tax' => 0,
            'total' => 1000,
        ]);
    }
}