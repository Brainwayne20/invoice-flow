<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Company;
use App\Scopes\CompanyScope;

class Expense extends Model
{
    use HasFactory;

    /* ===============================
        MASS ASSIGNMENT
    =============================== */

    protected $fillable = [
        'company_id',
        'title',
        'amount',
        'category',
        'expense_date',
        'notes',
    ];

    /* ===============================
        CASTS
    =============================== */

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    /* ===============================
        RELATIONSHIP
    =============================== */

    /**
     * 🏢 Expense belongs to a company
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /* ===============================
        MULTI-TENANCY SAFETY
    =============================== */

    protected static function booted()
    {
        /**
         * 🔒 Auto-assign company on create
         */
        static::creating(function ($expense) {
            if (auth()->check() && auth()->user()->companies()->first()) {
                $expense->company_id = auth()->user()->companies()->first()->id;
            }
        });

        /**
         * 🛡 Global tenant isolation
         */
        static::addGlobalScope(new CompanyScope);
    }
}