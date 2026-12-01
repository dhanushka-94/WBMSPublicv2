<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SystemConfiguration;
use Illuminate\Http\JsonResponse;

class SystemApiController extends Controller
{
    /**
     * System billing date: the default billing day, the next billing date and the days left.
     */
    public function billingDate(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => SystemConfiguration::billingInfo(),
            'timestamp' => now()->toISOString(),
        ]);
    }
}
