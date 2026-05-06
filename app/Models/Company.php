<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Company extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */
    protected $fillable = [
        'user_id',   // ✅ ADD THIS (critical fix)
        'name',
        'email',
        'phone',
        'address',
        'logo',
        'currency',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(
            Payment::class,
            Invoice::class,
            'company_id',
            'invoice_id',
            'id',
            'id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SAAS BUSINESS METRICS
    |--------------------------------------------------------------------------
    */

    public function totalRevenue(): float
    {
        return (float) $this->payments()
            ->whereNotNull('paid_at')
            ->sum('amount');
    }

    public function totalExpenses(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    public function netProfit(): float
    {
        return $this->totalRevenue() - $this->totalExpenses();
    }

    public function invoiceCount(): int
    {
        return $this->invoices()->count();
    }

    public function clientCount(): int
    {
        return $this->clients()->count();
    }

    /*
    |--------------------------------------------------------------------------
    | SAFETY HELPERS
    |--------------------------------------------------------------------------
    */

    public function isValid(): bool
    {
        return !empty($this->id);
    }

    public function safeRevenue(): float
    {
        return $this->totalRevenue() ?? 0;
    }
}