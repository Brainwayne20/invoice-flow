<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Invoice;

class InvoicePolicy
{
    /**
     * 🔒 View invoice
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $this->belongsToCompany($user, $invoice);
    }

    /**
     * ✏️ Update invoice
     */
    public function update(User $user, Invoice $invoice): bool
    {
        return $this->belongsToCompany($user, $invoice);
    }

    /**
     * 🗑 Delete invoice
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->belongsToCompany($user, $invoice);
    }

    /**
     * ➕ Create invoice
     */
    public function create(User $user): bool
    {
        return $user->companies()->exists();
    }

    /**
     * 🧠 CENTRAL SAFETY CHECK (IMPORTANT IMPROVEMENT)
     */
    private function belongsToCompany(User $user, Invoice $invoice): bool
    {
        $company = $user->companies()->first();

        if (!$company) {
            return false;
        }

        return $invoice->company_id === $company->id;
    }
}