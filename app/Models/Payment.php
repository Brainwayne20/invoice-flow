<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Invoice;

class Payment extends Model
{
    use HasFactory;

    /* ===============================
        MASS ASSIGNMENT
    =============================== */

    protected $fillable = [
        'invoice_id',
        'amount',
        'method',        // renamed from payment_method (cleaner)
        'reference',
        'paid_at',
        'notes',
        'stripe_payment_id', // optional for Stripe
    ];

    /* ===============================
        CASTS
    =============================== */

    protected $casts = [
        'amount'   => 'decimal:2',
        'paid_at'  => 'datetime',
    ];

    /* ===============================
        RELATIONSHIPS
    =============================== */

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function company()
    {
        return $this->invoice?->company();
    }

    /* ===============================
        QUERY SCOPES
    =============================== */

    public function scopeRecent(Builder $query)
    {
        return $query->orderByDesc('paid_at');
    }

    public function scopeForInvoice(Builder $query, $invoiceId)
    {
        return $query->where('invoice_id', $invoiceId);
    }

    public function scopeBetweenDates(Builder $query, $start, $end)
    {
        return $query->whereBetween('paid_at', [$start, $end]);
    }

    /* ===============================
        ACCESSORS
    =============================== */

    public function getFormattedAmountAttribute()
    {
        return number_format($this->amount, 2);
    }

    public function getMethodLabelAttribute()
    {
        return ucfirst($this->method);
    }
}