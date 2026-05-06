<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Expense;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportsController extends Controller
{
    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | TENANT CONTEXT (CENTRALIZED)
        |--------------------------------------------------------------------------
        */
        Tenant::abortIfMissing();

        $companyId = Tenant::id();

        /*
        |--------------------------------------------------------------------------
        | REVENUE (DERIVED FROM INVOICES → PAYMENTS)
        |--------------------------------------------------------------------------
        */
        $revenue = DB::table('payments')
            ->join('invoices', function ($join) use ($companyId) {
                $join->on('payments.invoice_id', '=', 'invoices.id')
                    ->where('invoices.company_id', $companyId);
            })
            ->select(
                DB::raw("DATE_FORMAT(payments.paid_at, '%Y-%m') as month"),
                DB::raw("SUM(payments.amount) as total")
            )
            ->whereNotNull('payments.paid_at')
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn ($row) => [
                'month' => $row->month,
                'total' => (float) $row->total,
            ]);

        /*
        |--------------------------------------------------------------------------
        | EXPENSES
        |--------------------------------------------------------------------------
        */
        $expenses = Expense::where('company_id', $companyId)
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw("SUM(amount) as total")
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(fn ($row) => [
                'month' => $row->month,
                'total' => (float) $row->total,
            ]);

        /*
        |--------------------------------------------------------------------------
        | INVOICE STATUS BREAKDOWN
        |--------------------------------------------------------------------------
        */
        $statusBreakdown = Invoice::where('company_id', $companyId)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->status,
                'total' => (int) $row->total,
            ]);

        /*
        |--------------------------------------------------------------------------
        | TOP CLIENTS (FULL TENANT SAFE JOIN)
        |--------------------------------------------------------------------------
        */
        $topClients = DB::table('invoices')
            ->join('payments', 'invoices.id', '=', 'payments.invoice_id')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->select(
                'clients.name',
                DB::raw('SUM(payments.amount) as total')
            )
            ->where('invoices.company_id', $companyId)
            ->where('payments.company_id', $companyId)
            ->groupBy('clients.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'total' => (float) $row->total,
            ]);

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */
        return Inertia::render('Reports', [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'statusBreakdown' => $statusBreakdown,
            'topClients' => $topClients,
        ]);
    }
}