<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Scopes\CompanyScope;
use Illuminate\Notifications\Notifiable;
use App\Support\Tenant;

class Client extends Model
{
    use HasFactory, Notifiable;

    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */
    protected $fillable = [
        'company_id',
        'name',
        'email',
        'phone',
        'address',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasManyThrough(
            Payment::class,
            Invoice::class,
            'client_id',
            'invoice_id',
            'id',
            'id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BOOT (TENANT SAFE)
    |--------------------------------------------------------------------------
    */
    protected static function booted()
    {
        // GLOBAL TENANT ISOLATION
        static::addGlobalScope(new CompanyScope);

        // FORCE company_id ONLY IF LOGGED IN CONTEXT EXISTS
        static::creating(function ($client) {
            if (!$client->company_id && Tenant::id()) {
                $client->company_id = Tenant::id();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | BUSINESS LOGIC
    |--------------------------------------------------------------------------
    */
    public function totalInvoiced()
    {
        return $this->invoices()->sum('total');
    }

    public function totalPaid()
    {
        return $this->payments()->sum('amount');
    }

    public function balance()
    {
        return max(0, $this->totalInvoiced() - $this->totalPaid());
    }
}