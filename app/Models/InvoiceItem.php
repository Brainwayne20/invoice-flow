<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class InvoiceItem extends Model
{
    use HasFactory;

    /* ===============================
        MASS ASSIGNMENT
    =============================== */

    protected $fillable = [
        'invoice_id',
        'description',
        'qty',
        'price',
    ];

    /* ===============================
        CASTS
    =============================== */

    protected $casts = [
        'qty' => 'decimal:2',
        'price' => 'decimal:2',
    ];

    /* ===============================
        RELATIONSHIP
    =============================== */

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * 🏢 Company via invoice (SAFE + SIMPLE)
     */
    public function company()
    {
        return $this->belongsToThrough(
            Company::class,
            Invoice::class
        );
    }

    /* ===============================
        ACCESSORS
    =============================== */

    /**
     * 💰 Line total (qty × price)
     */
    public function getLineTotalAttribute()
    {
        return (float) $this->qty * (float) $this->price;
    }

    /* ===============================
        MULTI-TENANCY SAFETY (FIXED)
    =============================== */

    protected static function booted()
    {
        /**
         * 🔒 Ensure company consistency from invoice
         * FIX: safely resolve invoice_id instead of relying on relation
         */
        static::creating(function ($item) {

            if (!$item->invoice_id) {
                throw new \Exception('InvoiceItem must have invoice_id');
            }

            $invoice = Invoice::find($item->invoice_id);

            if ($invoice) {
                $item->company_id = $invoice->company_id;
            }
        });

    }
}