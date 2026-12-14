<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MbgAiAdvisorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiAdvisorController extends Controller
{
    public function analyze(Request $request, MbgAiAdvisorService $advisor): JsonResponse
    {
        $validated = $request->validate([
            'focus' => 'nullable|in:all,route,waste',
            'range' => 'nullable|in:today,7days,30days,all',
        ]);

        $result = $advisor->analyze(
            Auth::user(),
            $validated['focus'] ?? 'all',
            $validated['range'] ?? '7days'
        );

        return response()->json($result);
    }
}
