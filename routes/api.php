<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ChartOfAccountController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::prefix('v1')->group(function () {

    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('profile', [AuthController::class, 'profile']);
        // Chart of Accounts Routes
        Route::apiResource('chart-of-accounts', ChartOfAccountController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::get('chart-of-accounts-create-data', [ChartOfAccountController::class, 'create']);
        Route::get('chart-of-accounts/{chartOfAccount}/edit-data', [ChartOfAccountController::class, 'edit']);
        Route::get('chart-of-accounts/sub-types', [ChartOfAccountController::class, 'getSubType']);
        // Journal Entries Routes
        Route::apiResource('journal-entries', JournalEntryController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::get('journal-entries-create-data', [JournalEntryController::class, 'create']);
        Route::get('journal-entries/{journalEntry}/edit-data', [JournalEntryController::class, 'edit']);
        Route::delete('journal-entries/items/{item_id}', [JournalEntryController::class, 'journalDestroy']);
        Route::delete('journal-entries/account', [JournalEntryController::class, 'accountDestroy']);

        // Reporting Routes
        Route::get('report/ledger-summary', [ReportController::class, 'ledgerSummary']);
        Route::get('report/balance-sheet/{view?}/{collapseview?}', [ReportController::class, 'balanceSheet']);
        Route::get('report/trial-balance/{view?}', [ReportController::class, 'trialBalanceSummary']);
    });
});
