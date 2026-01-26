<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\ChartOfAccountParent;
use App\Models\ChartOfAccountSubType;
use App\Models\ChartOfAccountType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChartOfAccountController extends Controller
{
    /**
     * GET /api/chart-of-accounts
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $creatorId = $user->id;

        $start = $request->start_date ?? '';
        $end   = $request->end_date ?? '';

        $filter = [
            'startDateRange' => $start,
            'endDateRange'   => $end,
        ];

        $types = ChartOfAccountType::where('created_by', $creatorId)->get();

        $accounts = ChartOfAccount::whereIn('type', $types->pluck('id'))
            ->where('created_by', $creatorId)
            ->with(['subType', 'parentAccount'])
            ->get()
            ->groupBy('type');

        $chartAccounts = [];
        foreach ($types as $type) {
            $chartAccounts[$type->name] = $accounts[$type->id] ?? collect();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'filter'        => $filter,
                'types'         => $types,
                'chartAccounts' => $chartAccounts,
            ],
        ], 200);
    }

    /**
     * GET /api/chart-of-accounts/create-data
     * (Instead of returning a create view, return the dropdown data.)
     */
    public function create(Request $request)
    {
        $user = $request->user();
        $creatorId = $user->id;

        $types = ChartOfAccountType::where('created_by', $creatorId)->get();

        $account_type = [
            null => 'Select',
        ];

        foreach ($types as $type) {
            $accountSubTypes = ChartOfAccountSubType::where('type', $type->id)
                ->where('created_by', $creatorId)
                ->get();

            $temp = [];
            foreach ($accountSubTypes as $subType) {
                $temp[$subType->id] = $subType->name;
            }

            $account_type[$type->name] = $temp;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'account_type' => $account_type,
            ],
        ], 200);
    }

    /**
     * POST /api/chart-of-accounts
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $creatorId = $user->id;

        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:255',
            'sub_type'  => 'nullable|integer',
            'parent'    => 'nullable|integer',
            'code'      => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_enabled'  => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        // If sub_type is provided, it must belong to this user
        $type = null;
        if ($request->filled('sub_type')) {
            $type = ChartOfAccountSubType::where('id', $request->sub_type)
                ->where('created_by', $creatorId)
                ->first();

            if (!$type) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid sub type.',
                ], 404);
            }
        }

        // If parent is provided, it must belong to this user
        $parentAccountModel = null;
        if ($request->filled('parent')) {
            $parentAccountModel = ChartOfAccount::where('id', $request->parent)
                ->where('created_by', $creatorId)
                ->first();

            if (!$parentAccountModel) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid parent account.',
                ], 404);
            }
        }

        // Create/find parent account record (same logic as original)
        $parentAccount = null;
        if ($parentAccountModel && $type) {
            $existingParentAccount = ChartOfAccountParent::where('name', $parentAccountModel->name)
                ->where('created_by', $creatorId)
                ->first();

            $parentAccount = $existingParentAccount ?: new ChartOfAccountParent();
            $parentAccount->name       = $parentAccountModel->name;
            $parentAccount->sub_type   = $request->sub_type;
            $parentAccount->type       = $type->type;
            $parentAccount->account    = $request->parent;
            $parentAccount->created_by = $creatorId;
            $parentAccount->save();
        }

        $account = new ChartOfAccount();
        $account->name        = $request->name;
        $account->code        = $request->code;
        $account->type        = $type?->type;              // null if no sub_type given
        $account->sub_type    = $request->sub_type;
        $account->parent      = $parentAccount->id ?? null;
        $account->description = $request->description;
        $account->is_enabled  = $request->boolean('is_enabled') ? 1 : 0;
        $account->created_by  = $creatorId;
        $account->save();

        return response()->json([
            'success' => true,
            'message' => 'Account successfully created.',
            'data'    => $account->load(['subType', 'parentAccount']),
        ], 201);
    }

    /**
     * GET /api/chart-of-accounts/{chartOfAccount}
     * (Optional, but useful for API)
     */
    public function show(Request $request, ChartOfAccount $chartOfAccount)
    {
        $user = $request->user();
        $creatorId = $user->id;

        if ($chartOfAccount->created_by !== $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $chartOfAccount->load(['subType', 'parentAccount']),
        ], 200);
    }

    /**
     * GET /api/chart-of-accounts/{chartOfAccount}/edit-data
     * (Instead of returning an edit view, return data the client needs.)
     */
    public function edit(Request $request, ChartOfAccount $chartOfAccount)
    {
        $user = $request->user();
        $creatorId = $user->id;

        if ($chartOfAccount->created_by !== $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $types = ChartOfAccountType::where('created_by', $creatorId)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'chartOfAccount' => $chartOfAccount->load(['subType', 'parentAccount']),
                'types'          => $types,
            ],
        ], 200);
    }

    /**
     * PUT/PATCH /api/chart-of-accounts/{chartOfAccount}
     */
    public function update(Request $request, ChartOfAccount $chartOfAccount)
    {
        $user = $request->user();
        $creatorId = $user->id;

        if ($chartOfAccount->created_by !== $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'code'        => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_enabled'  => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $chartOfAccount->name        = $request->name;
        $chartOfAccount->code        = $request->code;
        $chartOfAccount->description = $request->description;
        $chartOfAccount->is_enabled  = $request->boolean('is_enabled') ? 1 : 0;
        $chartOfAccount->save();

        return response()->json([
            'success' => true,
            'message' => 'Account successfully updated.',
            'data'    => $chartOfAccount->fresh()->load(['subType', 'parentAccount']),
        ], 200);
    }

    /**
     * DELETE /api/chart-of-accounts/{chartOfAccount}
     */
    public function destroy(Request $request, ChartOfAccount $chartOfAccount)
    {
        $user = $request->user();
        $creatorId = $user->id;

        if ($chartOfAccount->created_by !== $creatorId) {
            return response()->json([
                'success' => false,
                'message' => 'Not found.',
            ], 404);
        }

        $chartOfAccount->delete();

        return response()->json([
            'success' => true,
            'message' => 'Account successfully deleted.',
        ], 200);
    }

    /**
     * GET /api/chart-of-accounts/sub-types?type={sub_type_id}
     * (Kept same behavior, but restricted to token user data)
     */
    public function getSubType(Request $request)
    {
        $user = $request->user();
        $creatorId = $user->id;

        $request->validate([
            'type' => 'required|integer',
        ]);

        $types = ChartOfAccount::where('sub_type', $request->type)
            ->where('created_by', $creatorId)
            ->pluck('name', 'id');

        return response()->json([
            'success' => true,
            'data'    => $types,
        ], 200);
    }
}
