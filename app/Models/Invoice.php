<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Scopes\CompanyScope;
use Illuminate\Support\Facades\DB;
use App\Models\Company;
use App\Models\Client;
use App\Models\InvoiceItem;
use App\Models\Payment;

class Invoice extends Model
{
    use HasFactory;

    /* ===============================
        MASS ASSIGNMENT
    =============================== */

    protected $fillable = [
        'company_id',
        'client_id',
        'invoice_number',
        'issue_date',
        'due_date',
        'status',
        'subtotal',
        'discount',
        'tax_rate',
        'tax',
        'total',
        'notes',

        'is_recurring',
        'recurring_frequency',
        'next_run_at',
        'recurring_end_at',
        'source_invoice_id',

        'sent_at',
        'viewed_at',
        'paid_at',

        'last_reminder_sent_at',
        'last_overdue_checked_at',
        'last_email_sent_at',
    ];

    /* ===============================
        CASTS
    =============================== */

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',

        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',

        'is_recurring' => 'boolean',
        'next_run_at' => 'datetime',
        'recurring_end_at' => 'datetime',

        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /* ===============================
        RELATIONSHIPS
    =============================== */

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /* ===============================
        FINANCIAL ENGINE
    =============================== */

    public function subtotalAmount()
    {
        return $this->relationLoaded('items')
            ? $this->items->sum(fn ($i) => $i->qty * $i->price)
            : $this->items()->select(DB::raw('SUM(qty * price) as total'))->value('total') ?? 0;
    }

    public function getTotalPaidAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, (float) $this->total - $this->total_paid);
    }

    public function getComputedStatusAttribute(): string
    {
        if ($this->balance <= 0 && $this->total > 0) {
            return 'paid';
        }

        if ($this->total_paid > 0 && $this->balance > 0) {
            return 'partial';
        }

        if ($this->due_date && now()->gt($this->due_date) && $this->total_paid <= 0) {
            return 'overdue';
        }

        return 'unpaid';
    }

    /* ===============================
        STATUS SYNC
    =============================== */

    public function syncStatus(): string
    {
        $this->loadMissing('payments');

        $this->status = $this->computed_status;

        if ($this->status === 'paid' && !$this->paid_at) {
            $this->paid_at = now();
        }

        $this->save();

        return $this->status;
    }

    public function refreshTotals()
    {
        $this->loadMissing('items');

        $subtotal = $this->subtotalAmount();
        $afterDiscount = max(0, $subtotal - ($this->discount ?? 0));
        $tax = ($afterDiscount * ($this->tax_rate ?? 0)) / 100;

        $this->subtotal = $subtotal;
        $this->tax = $tax;
        $this->total = $afterDiscount + $tax;

        $this->save();

        return $this->syncStatus();
    }

    /* ===============================
        BOOT (SAFE VERSION)
    =============================== */

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {

            // only enforce in web/auth context
            if (!app()->runningInConsole() && !$invoice->company_id) {
                throw new \Exception("Missing company_id (tenant not set)");
            }

            if (!$invoice->company_id && auth()->check()) {
                $invoice->company_id = auth()->user()->company_id;
            }

            $year = now()->year;

            $count = static::whereYear('created_at', $year)
                ->where('company_id', $invoice->company_id)
                ->count() + 1;

            $invoice->invoice_number =
                'INV-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        });
    }

    /* ===============================
        GLOBAL SCOPE
    =============================== */

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }
}