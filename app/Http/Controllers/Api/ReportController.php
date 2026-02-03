<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use App\Models\TransactionLines;
use App\Models\ChartOfAccountParent;
use App\Models\ChartOfAccountType;
use App\Models\ChartOfAccountSubType;
use Illuminate\Support\Facades\DB;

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

    public function balanceSheet(Request $request, $view = '', $collapseview = 'expand')
    {
        $creatorId = $request->user()->id;

        if (!empty($request->start_date) && !empty($request->end_date)) {
            $start = $request->start_date;
            $end   = $request->end_date;
        } else {
            $start = date('Y-01-01');
            $end   = date('Y-m-d', strtotime('+1 day'));
        }

        $types = ChartOfAccountType::where('created_by', $creatorId)
            ->whereIn('name', ['Assets', 'Liabilities', 'Equity'])
            ->get();

        $totalAccounts = [];

        foreach ($types as $type) {
            $subTypes = ChartOfAccountSubType::where('type', $type->id)->get();

            $subTypeArray = [];

            foreach ($subTypes as $subType) {
                $parentAccounts = ChartOfAccountParent::where('sub_type', $subType->id)->get();

                $totalParentAccountArray = [];

                if ($parentAccounts->isNotEmpty()) {
                    foreach ($parentAccounts as $parentAccount) {

                        $parentAccountArray = [];
                        $parentAccountArrayTotal = [];

                        $parentAccs = TransactionLines::select(
                                'chart_of_accounts.id',
                                'chart_of_accounts.code',
                                'chart_of_accounts.name',
                                DB::raw('sum(debit) as totalDebit'),
                                DB::raw('sum(credit) as totalCredit')
                            )
                            ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                            ->leftJoin('chart_of_account_types', 'chart_of_accounts.type', 'chart_of_account_types.id')
                            ->where('chart_of_accounts.type', $type->id)
                            ->where('chart_of_accounts.sub_type', $subType->id)
                            ->where('chart_of_accounts.name', $parentAccount->name)
                            ->where('transaction_lines.created_by', $creatorId)
                            ->where('transaction_lines.date', '>=', $start)
                            ->where('transaction_lines.date', '<=', $end)
                            ->groupBy('account_id')
                            ->get()
                            ->toArray();

                        $accounts = TransactionLines::select(
                                'chart_of_accounts.id',
                                'chart_of_accounts.code',
                                'chart_of_accounts.name',
                                DB::raw('sum(debit) as totalDebit'),
                                DB::raw('sum(credit) as totalCredit')
                            )
                            ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                            ->where('chart_of_accounts.type', $type->id)
                            ->where('chart_of_accounts.sub_type', $subType->id)
                            ->where('chart_of_accounts.parent', $parentAccount->id)
                            ->where('transaction_lines.created_by', $creatorId)
                            ->where('transaction_lines.date', '>=', $start)
                            ->where('transaction_lines.date', '<=', $end)
                            ->groupBy('account_id')
                            ->get()
                            ->toArray();

                        if ($parentAccs == [] && $accounts != []) {
                            $parentAccs = ChartOfAccount::select(
                                    'chart_of_accounts.id',
                                    'chart_of_accounts.code',
                                    'chart_of_accounts.name',
                                    DB::raw('0 as totalDebit'),
                                    DB::raw('0 as totalCredit')
                                )
                                ->leftJoin('chart_of_account_parents', 'chart_of_accounts.id', 'chart_of_account_parents.account')
                                ->where('chart_of_accounts.type', $type->id)
                                ->where('chart_of_accounts.sub_type', $subType->id)
                                ->where('chart_of_accounts.name', $parentAccount->name)
                                ->where('chart_of_accounts.created_by', $creatorId)
                                ->get()
                                ->toArray();
                        }

                        if ($parentAccs != [] && $accounts == []) {
                            $parentAccs = [];
                        }

                        $parentcreditTotal = 0;
                        $parenntdebitTotal = 0;
                        $parenttotalAmount = 0;

                        foreach ($parentAccs as $acc) {
                            $balance = ($acc['totalCredit'] ?? 0) - ($acc['totalDebit'] ?? 0);

                            $data = [
                                'account_id'   => $acc['id'],
                                'account_code' => $acc['code'] ?? '',
                                'account_name' => $acc['name'] ?? '',
                                'account'      => 'parent',
                                'totalCredit'  => 0,
                                'totalDebit'   => 0,
                                'netAmount'    => $balance,
                            ];

                            $parentAccountArray[] = $data;
                            $parentcreditTotal += $data['totalCredit'];
                            $parenntdebitTotal += $data['totalDebit'];
                            $parenttotalAmount += $data['netAmount'];
                        }

                        foreach ($accounts as $acc) {
                            $balance = ($acc['totalCredit'] ?? 0) - ($acc['totalDebit'] ?? 0);

                            if ($balance != 0) {
                                $data = [
                                    'account_id'   => $acc['id'],
                                    'account_code' => $acc['code'] ?? '',
                                    'account_name' => $acc['name'] ?? '',
                                    'account'      => 'subAccount',
                                    'totalCredit'  => 0,
                                    'totalDebit'   => 0,
                                    'netAmount'    => $balance,
                                ];

                                $parentAccountArray[] = $data;
                                $parentcreditTotal += $data['totalCredit'];
                                $parenntdebitTotal += $data['totalDebit'];
                                $parenttotalAmount += $data['netAmount'];
                            }
                        }

                        if (!empty($parentAccountArray)) {
                            $dataTotal = [
                                'account_id'   => $parentAccount->account,
                                'account_code' => '',
                                'account'      => 'parentTotal',
                                'account_name' => 'Total ' . $parentAccount->name,
                                'totalCredit'  => $parentcreditTotal,
                                'totalDebit'   => $parenntdebitTotal,
                                'netAmount'    => $parenttotalAmount,
                            ];

                            $parentAccountArrayTotal[] = $dataTotal;

                            $totalArray = array_merge($parentAccountArray, $parentAccountArrayTotal);
                            $totalParentAccountArray[] = $totalArray;
                        }
                    }
                }

                if ($totalParentAccountArray != []) {
                    $accounts = TransactionLines::select(
                            'chart_of_accounts.id',
                            'chart_of_accounts.code',
                            'chart_of_accounts.name',
                            DB::raw('sum(debit) as totalDebit'),
                            DB::raw('sum(credit) as totalCredit')
                        )
                        ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                        ->leftJoin('chart_of_account_types', 'chart_of_accounts.type', 'chart_of_account_types.id')
                        ->leftJoin('chart_of_account_parents', 'chart_of_accounts.name', 'chart_of_account_parents.name')
                        ->where('chart_of_accounts.type', $type->id)
                        ->where('chart_of_accounts.sub_type', $subType->id)
                        ->where('chart_of_account_parents.account')
                        ->where('chart_of_accounts.parent', '=', 'chart_of_account_parents.id')
                        ->where('transaction_lines.created_by', $creatorId)
                        ->where('transaction_lines.date', '>=', $start)
                        ->where('transaction_lines.date', '<=', $end)
                        ->groupBy('account_id')
                        ->get()
                        ->toArray();
                } else {
                    $accounts = TransactionLines::select(
                            'chart_of_accounts.id',
                            'chart_of_accounts.code',
                            'chart_of_accounts.name',
                            DB::raw('sum(debit) as totalDebit'),
                            DB::raw('sum(credit) as totalCredit')
                        )
                        ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                        ->leftJoin('chart_of_account_types', 'chart_of_accounts.type', 'chart_of_account_types.id')
                        ->where('chart_of_accounts.type', $type->id)
                        ->where('chart_of_accounts.sub_type', $subType->id)
                        ->where('transaction_lines.created_by', $creatorId)
                        ->where('transaction_lines.date', '>=', $start)
                        ->where('transaction_lines.date', '<=', $end)
                        ->groupBy('account_id')
                        ->get()
                        ->toArray();
                }

                $creditTotal = 0;
                $debitTotal  = 0;
                $totalAmount = 0;

                $accountArray = [];

                foreach ($accounts as $acc) {
                    $balance = ($acc['totalCredit'] ?? 0) - ($acc['totalDebit'] ?? 0);

                    if ($balance != 0) {
                        $data = [
                            'account_id'   => $acc['id'],
                            'account_code' => $acc['code'] ?? '',
                            'account_name' => $acc['name'] ?? '',
                            'account'      => '',
                            'totalCredit'  => 0,
                            'totalDebit'   => 0,
                            'netAmount'    => $balance,
                        ];

                        $accountArray[][] = $data;
                        $creditTotal += $data['totalCredit'];
                        $debitTotal  += $data['totalDebit'];
                        $totalAmount += $data['netAmount'];
                    }
                }

                $totalAccountArray = [];
                $accountArrayTotal = [];

                if ($accountArray != []) {
                    $dataTotal = [
                        'account_id'   => '',
                        'account_code' => '',
                        'account'      => '',
                        'account_name' => 'Total ' . $subType->name,
                        'totalCredit'  => $creditTotal,
                        'totalDebit'   => $debitTotal,
                        'netAmount'    => 0,
                    ];

                    if (isset($totalParentAccountArray) && $totalParentAccountArray != []) {
                        $netAmount = 0;
                        foreach ($totalParentAccountArray as $innerArray) {
                            $lastElement = end($innerArray);
                            $netAmount += $lastElement['netAmount'] ?? 0;
                        }
                        $dataTotal['netAmount'] = $netAmount + $totalAmount;
                    } else {
                        $dataTotal['netAmount'] = $totalAmount;
                    }

                    $accountArrayTotal[][] = $dataTotal;
                    $totalAccountArray = array_merge($totalParentAccountArray, $accountArray, $accountArrayTotal);
                } elseif ($totalParentAccountArray != []) {
                    $dataTotal = [
                        'account_id'   => '',
                        'account_code' => '',
                        'account'      => '',
                        'account_name' => 'Total ' . $subType->name,
                        'totalCredit'  => $creditTotal,
                        'totalDebit'   => $debitTotal,
                        'netAmount'    => 0,
                    ];

                    $netAmount = 0;
                    foreach ($totalParentAccountArray as $innerArray) {
                        $lastElement = end($innerArray);
                        $netAmount += $lastElement['netAmount'] ?? 0;
                    }
                    $dataTotal['netAmount'] = $netAmount;

                    $accountArrayTotal[][] = $dataTotal;
                    $totalAccountArray = array_merge($totalParentAccountArray, $accountArrayTotal);
                }

                if ($totalAccountArray != []) {
                    $subTypeData = [
                        'subType' => $subType->name,
                        'account' => $totalAccountArray,
                    ];

                    $subTypeArray[] = ($subTypeData['account'] != [] && $subTypeData['subType'] != '') ? $subTypeData : [];
                }
            }

            $totalAccounts[$type->name] = $subTypeArray;
        }

        $finalView = $request->view ?? $view;
        if (!in_array($finalView, ['', 'vertical', 'horizontal'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid view. Allowed: vertical, horizontal',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => [
                    'startDateRange' => $start,
                    'endDateRange'   => $end,
                ],
                'view'         => $finalView === '' ? 'vertical' : $finalView,
                'collapseview' => $collapseview,
                'totalAccounts'=> $totalAccounts,
            ],
        ], 200);
    }

     public function trialBalanceSummary(Request $request, $view = "expand")
    {
        $creatorId = $request->user()->id;

        if (!empty($request->start_date) && !empty($request->end_date)) {
            $start = $request->start_date;
            $end   = $request->end_date;
        } else {
            $start = date('Y-01-01');
            $end   = date('Y-m-d', strtotime('+1 day'));
        }

        $types = ChartOfAccountType::where('created_by', $creatorId)->get();

        $totalAccounts = [];
        $totalAccount = [];

        foreach ($types as $type) {
            $parentAccounts = ChartOfAccountParent::where('type', $type->id)
                ->where('created_by', $creatorId)
                ->get();

            $totalParentAccountArray = [];

            if ($parentAccounts->isNotEmpty()) {
                foreach ($parentAccounts as $parentAccount) {
                    $parentAccountArray = [];
                    $parentAccountArrayTotal = [];

                    $parentAccs = TransactionLines::select(
                            'chart_of_accounts.id',
                            'chart_of_accounts.code',
                            'chart_of_accounts.name',
                            DB::raw('sum(debit) as totalDebit'),
                            DB::raw('sum(credit) as totalCredit')
                        )
                        ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                        ->leftJoin('chart_of_account_types', 'chart_of_accounts.type', 'chart_of_account_types.id')
                        ->where('chart_of_accounts.type', $type->id)
                        ->where('chart_of_accounts.name', $parentAccount->name)
                        ->where('transaction_lines.created_by', $creatorId)
                        ->where('transaction_lines.date', '>=', $start)
                        ->where('transaction_lines.date', '<=', $end)
                        ->groupBy('account_id')
                        ->get()
                        ->toArray();

                    $accounts = TransactionLines::select(
                            'chart_of_accounts.id',
                            'chart_of_accounts.code',
                            'chart_of_accounts.name',
                            DB::raw('sum(debit) as totalDebit'),
                            DB::raw('sum(credit) as totalCredit')
                        )
                        ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                        ->where('chart_of_accounts.type', $type->id)
                        ->where('chart_of_accounts.parent', $parentAccount->id)
                        ->where('transaction_lines.created_by', $creatorId)
                        ->where('transaction_lines.date', '>=', $start)
                        ->where('transaction_lines.date', '<=', $end)
                        ->groupBy('account_id')
                        ->get()
                        ->toArray();

                    if ($parentAccs == [] && $accounts != []) {
                        $parentAccs = ChartOfAccount::select(
                                'chart_of_accounts.id',
                                'chart_of_accounts.code',
                                'chart_of_accounts.name',
                                DB::raw('0 as totalDebit'),
                                DB::raw('0 as totalCredit')
                            )
                            ->leftJoin('chart_of_account_parents', 'chart_of_accounts.id', 'chart_of_account_parents.account')
                            ->where('chart_of_accounts.type', $type->id)
                            ->where('chart_of_accounts.name', $parentAccount->name)
                            ->where('chart_of_accounts.created_by', $creatorId)
                            ->get()
                            ->toArray();
                    } elseif ($parentAccs != [] && $accounts == []) {
                        $parentAccs = [];
                    }

                    $parentcreditTotal = 0;
                    $parenntdebitTotal = 0;

                    foreach ($parentAccs as $account) {
                        $data = [
                            'account_id'   => $account['id'],
                            'account_code' => $account['code'],
                            'account_name' => $account['name'],
                            'account'      => 'parent',
                            'totalCredit'  => $account['totalCredit'],
                            'totalDebit'   => $account['totalDebit'],
                        ];

                        $parentAccountArray[] = $data;
                        $parentcreditTotal += $data['totalCredit'];
                        $parenntdebitTotal += $data['totalDebit'];
                    }

                    foreach ($accounts as $account) {
                        $balance = $account['totalCredit'] - $account['totalDebit'];

                        if ($balance != 0) {
                            $data = [
                                'account_id'   => $account['id'],
                                'account_code' => $account['code'],
                                'account_name' => $account['name'],
                                'account'      => 'subAccount',
                                'totalCredit'  => $account['totalCredit'],
                                'totalDebit'   => $account['totalDebit'],
                            ];

                            $parentAccountArray[] = $data;
                            $parentcreditTotal += $data['totalCredit'];
                            $parenntdebitTotal += $data['totalDebit'];
                        }
                    }

                    if (!empty($parentAccountArray)) {
                        $dataTotal = [
                            'account_id'   => $parentAccount->account,
                            'account_code' => '',
                            'account'      => 'parentTotal',
                            'account_name' => 'Total ' . $parentAccount->name,
                            'totalCredit'  => $parentcreditTotal,
                            'totalDebit'   => $parenntdebitTotal,
                        ];

                        $parentAccountArrayTotal[] = $dataTotal;
                    }

                    if ($parentAccountArray != []) {
                        $totalArray = array_merge($parentAccountArray, $parentAccountArrayTotal);
                        $totalParentAccountArray[] = $totalArray;
                    }
                }
            }

            if ($totalParentAccountArray != []) {
                $accounts = TransactionLines::select(
                        'chart_of_accounts.id as account_id',
                        'chart_of_accounts.code as account_code',
                        'chart_of_accounts.name as account_name',
                        DB::raw('sum(debit) as totalDebit'),
                        DB::raw('sum(credit) as totalCredit')
                    )
                    ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                    ->leftJoin('chart_of_account_types', 'chart_of_accounts.type', 'chart_of_account_types.id')
                    ->leftJoin('chart_of_account_parents', 'chart_of_accounts.name', 'chart_of_account_parents.name')
                    ->where('chart_of_accounts.type', $type->id)
                    ->where('chart_of_account_parents.account')
                    ->where('chart_of_accounts.parent', '=', 'chart_of_account_parents.id')
                    ->where('transaction_lines.created_by', $creatorId)
                    ->where('transaction_lines.date', '>=', $start)
                    ->where('transaction_lines.date', '<=', $end)
                    ->groupBy('account_id')
                    ->get()
                    ->toArray();
            } else {
                $accounts = TransactionLines::select(
                        'chart_of_accounts.id as account_id',
                        'chart_of_accounts.code as account_code',
                        'chart_of_accounts.name as account_name',
                        DB::raw('sum(debit) as totalDebit'),
                        DB::raw('sum(credit) as totalCredit')
                    )
                    ->leftJoin('chart_of_accounts', 'transaction_lines.account_id', 'chart_of_accounts.id')
                    ->leftJoin('chart_of_account_types', 'chart_of_accounts.type', 'chart_of_account_types.id')
                    ->where('chart_of_accounts.type', $type->id)
                    ->where('transaction_lines.created_by', $creatorId)
                    ->where('transaction_lines.date', '>=', $start)
                    ->where('transaction_lines.date', '<=', $end)
                    ->groupBy('account_id')
                    ->get()
                    ->toArray();
            }

            $name = $type->name;

            if (!isset($totalAccount[$name])) {
                $totalAccount[$name] = [];
            }

            $totalAccount[$name] = array_merge($totalAccount[$name], $accounts);

            if ($totalParentAccountArray != []) {
                $totalAccount[$name] = array_merge_recursive($totalAccount[$name], $totalParentAccountArray[0]);
            }
        }

        foreach ($totalAccount as $category => $entries) {
            foreach ($entries as $entry) {
                if (!isset($entry['account_name'])) {
                    continue;
                }

                $name = $entry['account_name'];

                if (!isset($totalAccounts[$category][$name])) {
                    $totalAccounts[$category][$name] = [
                        'account_id'   => $entry['account_id'] ?? ($entry['account_id'] ?? null),
                        'account_code' => $entry['account_code'] ?? '',
                        'account_name' => $name,
                        'account'      => $entry['account'] ?? '',
                        'totalDebit'   => 0,
                        'totalCredit'  => 0,
                    ];
                }

                $totalDebit  = (float) ($entry['totalDebit'] ?? 0);
                $totalCredit = (float) ($entry['totalCredit'] ?? 0);

                if ($totalDebit < 0) {
                    $totalAccounts[$category][$name]['totalDebit']  += 0;
                    $totalAccounts[$category][$name]['totalCredit'] += -$totalDebit;
                } else {
                    $totalAccounts[$category][$name]['totalDebit']  += $totalDebit;
                    $totalAccounts[$category][$name]['totalCredit'] += $totalCredit;
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'filter' => [
                    'startDateRange' => $start,
                    'endDateRange'   => $end,
                ],
                'view'         => $view,
                'totalAccounts'=> $totalAccounts,
            ],
        ], 200);
    }
}
