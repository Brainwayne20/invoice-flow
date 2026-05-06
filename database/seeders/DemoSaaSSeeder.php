<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Company;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;

class DemoSaaSSeeder extends Seeder
{
    public function run(): void
    {
        // -------------------------
        // 1. USER
        // -------------------------
        $user = User::firstOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
            ]
        );

        // -------------------------
        // 2. COMPANY
        // -------------------------
        $company = Company::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => 'Demo SaaS Company',
            ]
        );

        // -------------------------
        // 3. CLIENTS (NO FACTORY - SAFE)
        // -------------------------
        $clients = [];

        for ($i = 1; $i <= 10; $i++) {
            $clients[] = Client::firstOrCreate(
                [
                    'email' => "client{$i}@test.com",
                ],
                [
                    'company_id' => $company->id,
                    'name' => "Client {$i}",
                    'phone' => '+234' . rand(7000000000, 9999999999),
                    'address' => 'Lagos, Nigeria',
                ]
            );
        }

        // -------------------------
        // 4. INVOICES (REALISTIC SAAS SIMULATION)
        // -------------------------
        foreach ($clients as $client) {

            $invoiceCount = rand(3, 6);

            for ($i = 0; $i < $invoiceCount; $i++) {

                $issueDate = Carbon::now()->subDays(rand(5, 120));
                $dueDate = (clone $issueDate)->addDays(14);

                $total = rand(100, 5000);
                $rand = rand(1, 100);

                $status = 'sent';
                $paidAt = null;

                // PAID (65%)
                if ($rand <= 65) {
                    $status = 'paid';
                    $paidAt = (clone $issueDate)->addDays(rand(1, 20));
                }

                // OVERDUE (15%)
                elseif ($rand > 85) {
                    $status = 'overdue';
                }

                // CREATE INVOICE
                $invoice = Invoice::create([
                    'company_id' => $company->id,
                    'client_id' => $client->id,
                    'invoice_number' => 'INV-' . rand(1000, 9999),
                    'subtotal' => $total,
                    'discount' => 0,
                    'tax_rate' => 0,
                    'tax' => 0,
                    'total' => $total,
                    'issue_date' => $issueDate,
                    'due_date' => $dueDate,
                    'status' => $status,
                    'paid_at' => $paidAt,
                ]);

                // PAYMENT (ONLY IF PAID)
               if ($status === 'paid') {
               Payment::create([
                  'company_id'     => $company->id,
                  'invoice_id'     => $invoice->id,
                  'amount'         => $invoice->total,
                  'payment_method' => 'card',
                  'payment_date'   => $paidAt,
                  'reference'      => 'PAY-' . rand(100000, 999999),
                  'notes'          => 'Auto generated payment',
                  'paid_at'        => $paidAt,
                ]);
              }
            }
        }
    }
}