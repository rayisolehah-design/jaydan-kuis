<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OmniAiService;
use App\Services\RentalService;
use Illuminate\Http\Request;

class AiRecommendationController extends Controller
{
    public function __construct(
        private readonly OmniAiService $ai,
        private readonly RentalService $rentals
    ) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'story' => ['required', 'string', 'max:2000'],
            'pickup_date' => ['required', 'date'],
            'return_date' => ['required', 'date', 'after_or_equal:pickup_date'],
        ]);

        if ($this->ai->isOutOfScopeStory($data['story'])) {
            return response()->json([
                'ai_available' => true,
                'in_scope' => false,
                'items' => [],
                'message' => 'Cerita di luar konteks penyewaan alat camping. Silakan ceritakan kebutuhan camping/pendakian atau pilih alat manual.',
            ], 422);
        }

        $available = $this->rentals->availableEquipment($data['pickup_date'], $data['return_date']);
        $result = $this->ai->recommend(
            $data['story'],
            $available,
            $data['pickup_date'],
            $data['return_date']
        );

        if (! $result['in_scope']) {
            return response()->json($result, 422);
        }

        return response()->json($result, $result['ai_available'] ? 200 : 503);
    }
}
