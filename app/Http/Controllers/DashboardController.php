<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Client;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        /*
        |--------------------------------------------------------------------------
        | SAAS TENANT CONTEXT (SAFE)
        |--------------------------------------------------------------------------
        */

        Tenant::abortIfMissing();

        $companyId = Tenant::id();

        /*
        |--------------------------------------------------------------------------
        | BASE QUERY (Prevents repetition + ensures isolation)
        |--------------------------------------------------------------------------
        */

        $invoiceQuery = Invoice::query()
            ->where('company_id', $companyId);

        /*
        |--------------------------------------------------------------------------
        | CORE STATS
        |--------------------------------------------------------------------------
        */

        $totalRevenue = (clone $invoiceQuery)
            ->whereNotNull('paid_at')
            ->sum('total');

        $overdueCount = (clone $invoiceQuery)
            ->where('status', 'overdue')
            ->count();

        $clientCount = Client::where('company_id', $companyId)->count();

        $totalInvoices = (clone $invoiceQuery)->count();

        $paidCount = (clone $invoiceQuery)
            ->where('status', 'paid')
            ->count();

        $sentCount = (clone $invoiceQuery)
            ->where('status', 'sent')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | CONVERSION RATE
        |--------------------------------------------------------------------------
        */

        $conversionRate = ($sentCount + $paidCount) > 0
            ? ($paidCount / ($sentCount + $paidCount)) * 100
            : 0;

        /*
        |--------------------------------------------------------------------------
        | INVOICE VELOCITY
        |--------------------------------------------------------------------------
        */

        $invoiceVelocity = (clone $invoiceQuery)
            ->whereNotNull('paid_at')
            ->selectRaw('AVG(DATEDIFF(paid_at, issue_date)) as avg_days')
            ->value('avg_days') ?? 0;

        /*
        |--------------------------------------------------------------------------
        | GROWTH RATE
        |--------------------------------------------------------------------------
        */

        $currentMonth = (clone $invoiceQuery)
            ->whereNotNull('paid_at')
            ->whereMonth('issue_date', now()->month)
            ->whereYear('issue_date', now()->year)
            ->sum('total');

        $lastMonth = (clone $invoiceQuery)
            ->whereNotNull('paid_at')
            ->whereMonth('issue_date', now()->subMonth()->month)
            ->whereYear('issue_date', now()->subMonth()->year)
            ->sum('total');

        $growthRate = $lastMonth > 0
            ? (($currentMonth - $lastMonth) / $lastMonth) * 100
            : 0;

        /*
        |--------------------------------------------------------------------------
        | MONTHLY REVENUE
        |--------------------------------------------------------------------------
        */

        $monthlyRevenueRaw = (clone $invoiceQuery)
            ->select(
                DB::raw("DATE_FORMAT(issue_date, '%Y-%m') as ym"),
                DB::raw("DATE_FORMAT(issue_date, '%b') as month"),
                DB::raw("SUM(total) as revenue")
            )
            ->whereNotNull('paid_at')
            ->groupBy('ym', 'month')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');

        $monthlyRevenue = collect(range(0, 11))->map(function ($i) {
            $date = now()->startOfYear()->addMonths($i);

            return [
                'ym' => $date->format('Y-m'),
                'month' => $date->format('M'),
            ];
        })->map(function ($item) use ($monthlyRevenueRaw) {
            return [
                'month' => $item['month'],
                'revenue' => isset($monthlyRevenueRaw[$item['ym']])
                    ? (float) $monthlyRevenueRaw[$item['ym']]->revenue
                    : 0,
            ];
        })->values();

        /*
        |--------------------------------------------------------------------------
        | RECENT INVOICES
        |--------------------------------------------------------------------------
        */

        $invoices = (clone $invoiceQuery)
            ->with('client')
            ->latest()
            ->paginate(10)
            ->through(function ($invoice) {
                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'client' => $invoice->client->name ?? 'N/A',
                    'total' => (float) $invoice->total,
                    'status' => $invoice->status,
                    'due_date' => $invoice->due_date,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        return Inertia::render('Dashboard', [
            'stats' => [
                'revenue' => (float) $totalRevenue,
                'overdue' => $overdueCount,
                'clients' => $clientCount,
                'total_invoices' => $totalInvoices,
                'paid' => $paidCount,
                'sent' => $sentCount,
                'growth_rate' => round($growthRate, 2),
                'conversion_rate' => round($conversionRate, 2),
                'invoice_velocity' => round($invoiceVelocity, 1),
            ],
            'invoices' => $invoices,
            'revenueChart' => $monthlyRevenue,
        ]);
    }
}