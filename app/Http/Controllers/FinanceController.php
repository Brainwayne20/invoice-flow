<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class FinanceController extends Controller
{
    /**
     * 📊 Finance Dashboard (Company Scoped)
     */
    public function index()
    {
        $companyId = auth()->user()->company_id;

       // abort_if(!$companyId, 403, 'No company assigned to this user.');

        /*
        |--------------------------------------------------------------------------
        | REVENUE (PAID INVOICES)
        |--------------------------------------------------------------------------
        */
        $revenue = Payment::whereHas('invoice', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | EXPENSES
        |--------------------------------------------------------------------------
        */
        $expenses = Expense::where('company_id', $companyId)->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | CASHFLOW
        |--------------------------------------------------------------------------
        */
        $cashflow = $revenue - $expenses;

        /*
        |--------------------------------------------------------------------------
        | OUTSTANDING INVOICES
        |--------------------------------------------------------------------------
        */
        $outstanding = Invoice::where('company_id', $companyId)
            ->whereIn('status', ['sent', 'overdue'])
            ->sum('total');

        /*
        |--------------------------------------------------------------------------
        | OVERDUE COUNT
        |--------------------------------------------------------------------------
        */
        $overdueCount = Invoice::where('company_id', $companyId)
            ->where('status', 'overdue')
            ->count();

        /*
        |--------------------------------------------------------------------------
        | MONTHLY FINANCIAL SNAPSHOT
        |--------------------------------------------------------------------------
        */
        $monthly = Invoice::select(
                DB::raw("DATE_FORMAT(issue_date, '%Y-%m') as month"),
                DB::raw("SUM(total) as revenue")
            )
            ->where('company_id', $companyId)
            ->whereNotNull('paid_at')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */
        return Inertia::render('Finance/Index', [
            'stats' => [
                'revenue' => $revenue,
                'expenses' => $expenses,
                'cashflow' => $cashflow,
                'outstanding' => $outstanding,
                'overdue' => $overdueCount,
            ],

            'monthly' => $monthly,
        ]);
    }
}