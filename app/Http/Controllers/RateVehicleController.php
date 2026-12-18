<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\RateVehicle;
use App\Models\Vehicle;

class RateVehicleController extends Controller
{
    public function showByVehicle($vehicleId)
    {
        $vehicle = Vehicle::findOrFail($vehicleId);
        $rate = RateVehicle::where('vehicle_id', $vehicle->id)->first();

        if (!$rate) {
            return response()->json([
                'exists' => false,
                'vehicle_id' => $vehicle->id,
                'data' => [
                    'distance_rates' => [],
                    'waiting_time_rates' => [],
                    'gratuity' => 0,
                    'base_rate' => 0,
                ],
            ]);
        }

        return response()->json([
            'exists' => true,
            'id' => $rate->id,
            'vehicle_id' => $vehicle->id,
            'data' => [
                'distance_rates' => json_decode($rate->distance_rates ?: '[]', true),
                'waiting_time_rates' => json_decode($rate->waiting_time_rates ?: '[]', true),
                'gratuity' => (float)($rate->gratuity ?: 0),
                'base_rate' => (float)($rate->base_rate ?: 0),
            ],
        ]);
    }

    public function calculateFare(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'distance_kms' => 'required|numeric|min:0',
        ]);
        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $rateRec = RateVehicle::where('vehicle_id', $vehicle->id)->first();
        $distanceKms = (float)$validated['distance_kms'];
        $miles = $distanceKms / 1.60934;
        $base = 0.0;
        $gratuityPct = 0.0;
        $distanceRates = [];
        if ($rateRec) {
            $base = (float)($rateRec->base_rate ?? 0);
            $gratuityPct = (float)($rateRec->gratuity ?? 0);
            $distanceRates = json_decode($rateRec->distance_rates ?: '[]', true) ?: [];
        } else {
            $base = (float)($vehicle->base_fare ?? 0);
            $gratuityPct = 0.0;
            $distanceRates = [
                ['distance' => 'remaining', 'rate' => (float)($vehicle->per_km_rate ?? 0)],
            ];
        }
        $remaining = $miles;
        $charge = 0.0;
        foreach ($distanceRates as $idx => $seg) {
            $isRemaining = isset($seg['distance']) && (string)$seg['distance'] === 'remaining';
            $rate = (float)($seg['rate'] ?? 0);
            if ($isRemaining) {
                break;
            }
            $cap = (float)$seg['distance'];
            if ($cap <= 0 || $remaining <= 0) {
                continue;
            }
            $take = min($remaining, $cap);
            $charge += $take * $rate;
            $remaining -= $take;
        }
        $remainingRate = 0.0;
        foreach ($distanceRates as $seg) {
            if (isset($seg['distance']) && (string)$seg['distance'] === 'remaining') {
                $remainingRate = (float)($seg['rate'] ?? 0);
                break;
            }
        }
        if ($remaining > 0) {
            $charge += $remaining * $remainingRate;
        }
        $subtotal = $base + $charge;
        $gratuityAmount = $subtotal * ($gratuityPct / 100.0);
        $total = $subtotal + $gratuityAmount;
        return response()->json([
            'vehicle_id' => $vehicle->id,
            'input' => [
                'distance_kms' => $distanceKms,
                'distance_miles' => round($miles, 2),
            ],
            'breakdown' => [
                'base_rate' => round($base, 2),
                'distance_charge' => round($charge, 2),
                'gratuity_pct' => $gratuityPct,
                'gratuity_amount' => round($gratuityAmount, 2),
            ],
            'total' => round($total, 2),
        ]);
    }

    public function update($id, Request $request)
    {
        $validated = $request->validate([
            'distance_rates' => 'array',
            'waiting_time_rates' => 'array',
            'gratuity' => 'nullable|numeric',
            'base_rate' => 'nullable|numeric',
        ]);

        $rate = RateVehicle::findOrFail($id);
        if (isset($validated['distance_rates'])) {
            $rate->distance_rates = json_encode(self::normalizeRates($validated['distance_rates']));
        }
        if (isset($validated['waiting_time_rates'])) {
            $rate->waiting_time_rates = json_encode(self::normalizeTimeRates($validated['waiting_time_rates']));
        }
        if (array_key_exists('gratuity', $validated)) {
            $rate->gratuity = $validated['gratuity'] ?? 0;
        }
        if (array_key_exists('base_rate', $validated)) {
            $rate->base_rate = $validated['base_rate'] ?? 0;
        }
        $rate->save();

        return response()->json([
            'message' => 'Rate updated',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'distance_rates' => 'array',
            'waiting_time_rates' => 'array',
            'gratuity' => 'nullable|numeric',
            'base_rate' => 'nullable|numeric',
        ]);
        $rate = RateVehicle::firstOrNew([
            'vehicle_id' => $validated['vehicle_id'],
        ]);
        $rate->distance_rates = json_encode(self::normalizeRates($validated['distance_rates'] ?? []));
        $rate->waiting_time_rates = json_encode(self::normalizeTimeRates($validated['waiting_time_rates'] ?? []));
        $rate->gratuity = $validated['gratuity'] ?? 0;
        $rate->base_rate = $validated['base_rate'] ?? 0;
        $rate->save();
        return response()->json([
            'id' => $rate->id,
            'message' => 'Rate created',
        ]);
    }

    public function destroy($id)
    {
        $rate = RateVehicle::findOrFail($id);
        $rate->delete();
        return response()->json([
            'message' => 'Rate deleted',
        ]);
    }

    private static function normalizeRates(array $rates): array
    {
        return array_map(function ($item) {
            return [
                'distance' => (string)($item['distance'] ?? ''),
                'rate' => (float)($item['rate'] ?? 0),
                '_id' => (string)($item['_id'] ?? Str::lower(Str::random(24))),
            ];
        }, $rates);
    }

    private static function normalizeTimeRates(array $rates): array
    {
        return array_map(function ($item) {
            return [
                'time' => (string)($item['time'] ?? ''),
                'rate' => (float)($item['rate'] ?? 0),
                '_id' => (string)($item['_id'] ?? Str::lower(Str::random(24))),
            ];
        }, $rates);
    }
}
