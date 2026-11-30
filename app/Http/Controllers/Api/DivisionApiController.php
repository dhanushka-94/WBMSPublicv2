<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Division;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DivisionApiController extends Controller
{
    /**
     * List divisions.
     *
     * ?active=1   (default) only active divisions
     * ?active=0   only inactive divisions
     * ?active=all every division
     */
    public function index(Request $request): JsonResponse
    {
        $filter = (string) $request->query('active', '1');

        if (! in_array($filter, ['0', '1', 'all'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => ['active' => ['The active filter must be 1, 0 or all.']],
            ], 422);
        }

        $query = Division::query()->withCount('customers')->orderBy('name');

        if ($filter === '1') {
            $query->where('is_active', true);
        } elseif ($filter === '0') {
            $query->where('is_active', false);
        }

        $divisions = $query->get()->map(fn (Division $division) => [
            'id' => $division->id,
            'code' => $division->custom_id,
            'name' => $division->name,
            'description' => $division->description,
            'is_active' => (bool) $division->is_active,
            'customers_count' => (int) $division->customers_count,
        ])->values();

        return response()->json([
            'success' => true,
            'data' => $divisions,
            'meta' => [
                'count' => $divisions->count(),
                'active' => $filter,
            ],
        ]);
    }
}
