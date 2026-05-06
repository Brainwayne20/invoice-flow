<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\Company;
use Illuminate\Database\Seeder;

class ExpenseSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();

        Expense::create([
            'company_id' => $company->id,
            'title' => 'Office Rent',
            'amount' => 500,
            'category' => 'Rent',
            'expense_date' => now(),
            'notes' => 'Monthly office rent',
        ]);

        Expense::create([
            'company_id' => $company->id,
            'title' => 'Internet Subscription',
            'amount' => 50,
            'category' => 'Utilities',
            'expense_date' => now(),
            'notes' => 'Monthly internet bill',
        ]);
    }
}