<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\TransactionLines;
use App\Models\Utility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class JournalEntryController extends Controller
{
    /**
     * GET /api/journal-entries
     */
    public function index(Request $request)
    {
        $creatorId = $request->user()->id;

        $journalEntries = JournalEntry::where('created_by', $creatorId)->get();

        return response()->json([
            'success' => true,
            'data'    => $journalEntries,
        ], 200);
    }

    /**
     * GET /api/journal-entries/create-data
     */
    public function create(Request $request)
    {
        $creatorId = $request->user()->id;

        $accounts = ChartOfAccount::selectRaw('CONCAT(code, " - ", name) AS code_name, id')
            ->where('created_by', $creatorId)
            ->get()
            ->pluck('code_name', 'id');

        $journalId = $this->journalNumber($creatorId);

        return response()->json([
            'success' => true,
            'data' => [
                'accounts'  => $accounts,
                'journalId' => $journalId,
            ],
        ], 200);
    }

    /**
     * POST /api/journal-entries
     */
    public function store(Request $request)
    {
        $creatorId = $request->user()->id;

        $validator = Validator::make($request->all(), [
            'date'     => 'required',
            'accounts' => 'required|array|min:1',
            'accounts.*.account' => 'required|integer',
            'accounts.*.description' => 'nullable|string',
            'accounts.*.debit'  => 'nullable|numeric|min:0',
            'accounts.*.credit' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $accounts = $request->accounts;

        $totalDebit  = 0;
        $totalCredit = 0;

        for ($i = 0; $i < count($accounts); $i++) {
            $debit  = isset($accounts[$i]['debit']) ? (float) $accounts[$i]['debit'] : 0;
            $credit = isset($accounts[$i]['credit']) ? (float) $accounts[$i]['credit'] : 0;

            $totalDebit  += $debit;
            $totalCredit += $credit;
        }

        if ($totalCredit != $totalDebit) {
            return response()->json([
                'success' => false,
                'message' => 'Debit and Credit must be Equal.',
            ], 422);
        }

        $journal = new JournalEntry();
        $journal->journal_id  = $this->journalNumber($creatorId);
        $journal->date        = $request->date;
        $journal->reference   = $request->reference;
        $journal->description = $request->description;
        $journal->created_by  = $creatorId;
        $journal->save();

        for ($i = 0; $i < count($accounts); $i++) {
            $journalItem              = new JournalItem();
            $journalItem->journal     = $journal->id;
            $journalItem->account     = $accounts[$i]['account'];
            $journalItem->description = $accounts[$i]['description'] ?? null;
            $journalItem->debit       = isset($accounts[$i]['debit']) ? $accounts[$i]['debit'] : 0;
            $journalItem->credit      = isset($accounts[$i]['credit']) ? $accounts[$i]['credit'] : 0;
            $journalItem->save();

            // update bank account balances
            $bankAccounts = BankAccount::where('chart_account_id', $accounts[$i]['account'])->get();
            if ($bankAccounts->isNotEmpty()) {
                foreach ($bankAccounts as $bankAccount) {
                    $old_balance = $bankAccount->opening_balance;

                    if ($journalItem->debit > 0) {
                        $new_balance = $old_balance - $journalItem->debit;
                    } elseif ($journalItem->credit > 0) {
                        $new_balance = $old_balance + $journalItem->credit;
                    } else {
                        $new_balance = $old_balance;
                    }

                    $bankAccount->opening_balance = $new_balance;
                    $bankAccount->save();
                }
            }

            // transaction lines
            if (isset($accounts[$i]['debit']) && (float) $accounts[$i]['debit'] > 0) {
                $data = [
                    'account_id'          => $accounts[$i]['account'],
                    'transaction_type'    => 'Debit',
                    'transaction_amount'  => $accounts[$i]['debit'],
                    'reference'           => 'Journal',
                    'reference_id'        => $journal->id,
                    'reference_sub_id'    => $journalItem->id,
                    'date'                => $journal->date,
                ];
            } else {
                $data = [
                    'account_id'          => $accounts[$i]['account'],
                    'transaction_type'    => 'Credit',
                    'transaction_amount'  => $accounts[$i]['credit'] ?? 0,
                    'reference'           => 'Journal',
                    'reference_id'        => $journal->id,
                    'reference_sub_id'    => $journalItem->id,
                    'date'                => $journal->date,
                ];
            }

            Utility::addTransactionLines($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Journal entry successfully created.',
            'data'    => $journal,
        ], 201);
    }

    /**
     * GET /api/journal-entries/{journalEntry}
     */
    public function show(Request $request, JournalEntry $journalEntry)
    {
        $creatorId = $request->user()->id;

        if ($journalEntry->created_by != $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $accounts = $journalEntry->accounts; // assumes relation exists
        $settings = Utility::settings();

        return response()->json([
            'success' => true,
            'data' => [
                'journalEntry' => $journalEntry,
                'accounts'     => $accounts,
                'settings'     => $settings,
            ],
        ], 200);
    }

    /**
     * GET /api/journal-entries/{journalEntry}/edit-data
     */
    public function edit(Request $request, JournalEntry $journalEntry)
    {
        $creatorId = $request->user()->id;

        if ($journalEntry->created_by != $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $accounts = ChartOfAccount::selectRaw('CONCAT(code, " - ", name) AS code_name, id')
            ->where('created_by', $creatorId)
            ->get()
            ->pluck('code_name', 'id');

        return response()->json([
            'success' => true,
            'data' => [
                'accounts'     => $accounts,
                'journalEntry' => $journalEntry,
            ],
        ], 200);
    }

    /**
     * PUT/PATCH /api/journal-entries/{journalEntry}
     *
     */
    public function update(Request $request, JournalEntry $journalEntry)
    {
        $creatorId = $request->user()->id;

        if ($journalEntry->created_by != $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'date'     => 'required',
            'accounts' => 'required|array|min:1',
            'accounts.*.id' => 'nullable|integer',
            'accounts.*.account' => 'required|integer',
            'accounts.*.description' => 'nullable|string',
            'accounts.*.debit'  => 'nullable|numeric|min:0',
            'accounts.*.credit' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $accounts = $request->accounts;

        // Recalculate totals (your original code declared totals but never updated them properly)
        $totalDebit  = 0;
        $totalCredit = 0;
        foreach ($accounts as $row) {
            $totalDebit  += isset($row['debit']) ? (float) $row['debit'] : 0;
            $totalCredit += isset($row['credit']) ? (float) $row['credit'] : 0;
        }

        if ($totalCredit != $totalDebit) {
            return response()->json([
                'success' => false,
                'message' => 'Debit and Credit must be Equal.',
            ], 422);
        }

        // Update main journal entry
        $journalEntry->date        = $request->date;
        $journalEntry->reference   = $request->reference;
        $journalEntry->description = $request->description;
        $journalEntry->save();

        // Update/Create items + transaction lines
        foreach ($accounts as $row) {
            $journalItem = isset($row['id']) ? JournalItem::find($row['id']) : null;
            if (!$journalItem) {
                $journalItem = new JournalItem();
                $journalItem->journal = $journalEntry->id;
            }

            $journalItem->account     = $row['account'];
            $journalItem->description = $row['description'] ?? null;
            $journalItem->debit       = $row['debit'] ?? 0;
            $journalItem->credit      = $row['credit'] ?? 0;
            $journalItem->save();

            // update bank account balances
            $bankAccounts = BankAccount::where('chart_account_id', $row['account'])->get();
            if ($bankAccounts->isNotEmpty()) {
                foreach ($bankAccounts as $bankAccount) {
                    $old_balance = $bankAccount->opening_balance;

                    if ($journalItem->debit > 0) {
                        $new_balance = $old_balance - $journalItem->debit;
                    } elseif ($journalItem->credit > 0) {
                        $new_balance = $old_balance + $journalItem->credit;
                    } else {
                        $new_balance = $old_balance;
                    }

                    $bankAccount->opening_balance = $new_balance;
                    $bankAccount->save();
                }
            }

            // transaction lines
            if (isset($row['debit']) && (float) $row['debit'] > 0) {
                $data = [
                    'account_id'         => $row['account'],
                    'transaction_type'   => 'Debit',
                    'transaction_amount' => $row['debit'],
                    'reference'          => 'Journal',
                    'reference_id'       => $journalEntry->id,
                    'reference_sub_id'   => $journalItem->id,
                    'date'               => $journalEntry->date,
                ];
            } else {
                $data = [
                    'account_id'         => $row['account'],
                    'transaction_type'   => 'Credit',
                    'transaction_amount' => $row['credit'] ?? 0,
                    'reference'          => 'Journal',
                    'reference_id'       => $journalEntry->id,
                    'reference_sub_id'   => $journalItem->id,
                    'date'               => $journalEntry->date,
                ];
            }

            Utility::addTransactionLines($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Journal entry successfully updated.',
            'data'    => $journalEntry->fresh(),
        ], 200);
    }

    /**
     * DELETE /api/journal-entries/{journalEntry}
     */
    public function destroy(Request $request, JournalEntry $journalEntry)
    {
        $creatorId = $request->user()->id;

        if ($journalEntry->created_by != $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $journalEntry->delete();

        JournalItem::where('journal', $journalEntry->id)->delete();

        TransactionLines::where('reference_id', $journalEntry->id)
            ->where('reference', 'Journal')
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Journal entry successfully deleted.',
        ], 200);
    }

    /**
     * DELETE /api/journal-entries/items/{item_id}
     * (From your journalDestroy)
     */
    public function journalDestroy(Request $request, $item_id)
    {
        $creatorId = $request->user()->id;

        $journalItem = JournalItem::find($item_id);

        if (!$journalItem) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $journal = JournalEntry::find($journalItem->journal);
        if (!$journal || $journal->created_by != $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $journalItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Journal successfully deleted.',
        ], 200);
    }

    /**
     * DELETE /api/journal-entries/account
     */
    public function accountDestroy(Request $request)
    {
        $creatorId = $request->user()->id;

        $request->validate([
            'id' => 'required|integer',
        ]);

        $journalItem = JournalItem::find($request->id);

        if (!$journalItem) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $journal = JournalEntry::find($journalItem->journal);
        if (!$journal || $journal->created_by != $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $journalItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Journal entry account successfully deleted.',
        ], 200);
    }

    /**
     * Next Journal Number (now accepts creator id)
     */
    protected function journalNumber(int $creatorId): int
    {
        $latest = JournalEntry::where('created_by', $creatorId)->latest()->first();

        if (!$latest) {
            return 1;
        }

        return (int) $latest->journal_id + 1;
    }
}