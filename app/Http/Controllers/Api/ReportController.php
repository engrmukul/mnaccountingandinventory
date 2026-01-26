<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * GET /api/v1/reports/ledger-summary
     */
    public function ledgerSummary(Request $request)
    {
        $creatorId = $request->user()->id;

        $accountsList = ChartOfAccount::where('created_by', $creatorId)
            ->pluck('name', 'id');

        if (!empty($request->start_date) && !empty($request->end_date)) {
            $start = $request->start_date;
            $end   = $request->end_date;
        } else {
            $start = date('Y-m-01');
            $end   = date('Y-m-t');
        }

        if (!empty($request->account)) {
            $chart_accounts = ChartOfAccount::where('id', $request->account)
                ->where('created_by', $creatorId)
                ->get();
        } else {
            $chart_accounts = ChartOfAccount::where('created_by', $creatorId)->get();
        }

        $accounts = ChartOfAccount::select('id', 'code', 'name', 'parent')
            ->where('parent', 0)
            ->where('created_by', $creatorId)
            ->get()
            ->toArray();

        $subAccounts = ChartOfAccount::select(
                'chart_of_accounts.id',
                'chart_of_accounts.code',
                'chart_of_accounts.name',
                'chart_of_account_parents.account'
            )
            ->leftJoin(
                'chart_of_account_parents',
                'chart_of_accounts.parent',
                '=',
                'chart_of_account_parents.id'
            )
            ->where('chart_of_accounts.parent', '!=', 0)
            ->where('chart_of_accounts.created_by', $creatorId)
            ->get()
            ->toArray();

        $filter = [
            'balance'        => 0,
            'credit'         => 0,
            'debit'          => 0,
            'startDateRange' => $start,
            'endDateRange'   => $end,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'filter'         => $filter,
                'accountsList'   => $accountsList,
                'accounts'       => $accounts,
                'subAccounts'    => $subAccounts,
                'chart_accounts' => $chart_accounts,
            ],
        ], 200);
    }
}
