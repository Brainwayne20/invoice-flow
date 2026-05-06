<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\AuditLog;
use App\Models\Client;
use App\Http\Requests\StoreInvoiceRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Jobs\SendInvoiceEmailJob;
use App\Support\Tenant;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */
    public function create(): Response
    {
        Tenant::abortIfMissing();

        $company = Tenant::company();

        if (!$company) {
            abort(403, 'No company found for this user.');
        }

        return Inertia::render('Invoices/Create', [
            'clients' => $company->clients()
                ->select('id', 'name', 'email')
                ->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STORE INVOICE
    |--------------------------------------------------------------------------
    */
    public function store(StoreInvoiceRequest $request)
    {
        $this->authorize('create', Invoice::class);

        Tenant::abortIfMissing();

        $validated = $request->validated();

        $companyId = Tenant::id();
        $userId = Auth::id();

        if (!$companyId) {
            abort(403, 'Company missing for user.');
        }

        if (!$userId) {
            abort(403, 'User session expired. Please login again.');
        }

        $invoice = DB::transaction(function () use ($validated, $companyId, $userId) {

            $client = Client::where('company_id', $companyId)
                ->where('id', $validated['client_id'])
                ->firstOrFail();

            $invoice = Invoice::create([
                'company_id' => $companyId,
                'client_id' => $client->id,
                'issue_date' => now(),
                'due_date' => now()->addDays(7),
                'status' => 'draft',

                'discount' => $validated['discount'] ?? 0,
                'tax_rate' => $validated['tax_rate'] ?? 0,

                'subtotal' => 0,
                'tax' => 0,
                'total' => 0,

                'notes' => $validated['notes'] ?? null,

                'is_recurring' => $validated['is_recurring'] ?? false,
                'recurring_frequency' => $validated['recurring_frequency'] ?? null,
                'next_run_at' => !empty($validated['is_recurring'])
                    ? now()->addMonth()
                    : null,
                'recurring_end_at' => $validated['recurring_end_at'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $invoice->items()->create([
                    'description' => $item['description'],
                    'qty' => $item['quantity'],
                    'price' => $item['unit_price'],
                ]);
            }

            $invoice->refreshTotals();

            AuditLog::create([
                'company_id' => $companyId,
                'user_id' => $userId,
                'action' => 'invoice_created',
                'model_type' => Invoice::class,
                'model_id' => $invoice->id,
                'meta' => [
                    'total' => $invoice->total,
                    'client_id' => $client->id,
                ],
            ]);

            return $invoice;
        });

        SendInvoiceEmailJob::dispatch($invoice)->onQueue('emails');

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Invoice created successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */
    public function show(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        Tenant::abortIfMissing();

        abort_unless($invoice->company_id === Tenant::id(), 403);

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice->load('items', 'client', 'payments')
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PUBLIC VIEW
    |--------------------------------------------------------------------------
    */
    public function publicShow(Invoice $invoice): Response
    {
        if ($invoice->status === 'draft') {
            abort(404);
        }

        return Inertia::render('Public/InvoicePay', [
            'invoice' => $invoice->load('client', 'items', 'payments'),
            'balance' => $invoice->balance(),
            'stripeKey' => config('services.stripe.key'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SEND
    |--------------------------------------------------------------------------
    */
    public function send(Invoice $invoice)
    {
        $this->authorize('update', $invoice);

        Tenant::abortIfMissing();

        abort_unless($invoice->company_id === Tenant::id(), 403);

        $invoice->markAsSent();

        AuditLog::create([
            'company_id' => Tenant::id(),
            'user_id' => Auth::id(),
            'action' => 'invoice_sent',
            'model_type' => Invoice::class,
            'model_id' => $invoice->id,
            'meta' => ['status' => 'sent'],
        ]);

        SendInvoiceEmailJob::dispatch($invoice)->onQueue('emails');

        return back()->with('success', 'Invoice sent successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | VIEW TRACKING
    |--------------------------------------------------------------------------
    */
    public function view(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        Tenant::abortIfMissing();

        abort_unless($invoice->company_id === Tenant::id(), 403);

        $invoice->markAsViewed();

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice->load('items', 'client', 'payments')
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EMAIL PIXEL
    |--------------------------------------------------------------------------
    */
    public function trackOpen(Invoice $invoice)
    {
        if (!$invoice->viewed_at) {
            $invoice->markAsViewed();
        }

        return response(base64_decode(
            'R0lGODlhAQABAPAAAAAAAAAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw=='
        ))->header('Content-Type', 'image/gif');
    }
}