<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\RateCityGroup;
use App\Models\RateCityGroupVehicleRate;
use App\Models\Vehicle;

class RateCityGroupController extends Controller
{
    private static function nRates(array $rates): array
    {
        return array_map(function ($item) {
            return [
                'distance' => (string)($item['distance'] ?? ''),
                'rate' => (float)($item['rate'] ?? 0),
                '_id' => (string)($item['_id'] ?? Str::lower(Str::random(24))),
            ];
        }, $rates);
    }

    private static function nTimeRates(array $rates): array
    {
        return array_map(function ($item) {
            return [
                'time' => (string)($item['time'] ?? ''),
                'rate' => (float)($item['rate'] ?? 0),
                '_id' => (string)($item['_id'] ?? Str::lower(Str::random(24))),
            ];
        }, $rates);
    }

    public function index()
    {
        $groups = RateCityGroup::with(['vehicleRates.vehicle'])->orderBy('created_at', 'desc')->get();
        return response()->json([
            'data' => $groups->map(function ($g) {
                return [
                    'id' => $g->id,
                    'name' => $g->name,
                    'cities' => $g->cities ?: [],
                    'vehicles' => $g->vehicleRates->map(function ($vr) {
                        return [
                            'vehicle_id' => $vr->vehicle_id,
                            'vehicle_name' => optional($vr->vehicle)->vehicle_name,
                            'distance_rates' => $vr->distance_rates ?: [],
                            'waiting_time_rates' => $vr->waiting_time_rates ?: [],
                            'gratuity' => (float)($vr->gratuity ?? 0),
                            'base_rate' => (float)($vr->base_rate ?? 0),
                        ];
                    }),
                ];
            }),
        ]);
    }

    public function show($id)
    {
        $g = RateCityGroup::with(['vehicleRates'])->findOrFail($id);
        return response()->json([
            'id' => $g->id,
            'name' => $g->name,
            'cities' => $g->cities ?: [],
            'vehicles' => $g->vehicleRates->map(function ($vr) {
                return [
                    'vehicle_id' => $vr->vehicle_id,
                    'distance_rates' => $vr->distance_rates ?: [],
                    'waiting_time_rates' => $vr->waiting_time_rates ?: [],
                    'gratuity' => (float)($vr->gratuity ?? 0),
                    'base_rate' => (float)($vr->base_rate ?? 0),
                ];
            }),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'cities' => 'required|array|min:1',
            'cities.*.place_id' => 'required|string|max:128',
            'cities.*.name' => 'required|string|max:255',
            'vehicles' => 'required|array|min:1',
            'vehicles.*.vehicle_id' => 'required|exists:vehicles,id',
            'vehicles.*.distance_rates' => 'array',
            'vehicles.*.waiting_time_rates' => 'array',
            'vehicles.*.gratuity' => 'nullable|numeric',
            'vehicles.*.base_rate' => 'nullable|numeric',
        ]);

        $group = new RateCityGroup();
        $group->name = $validated['name'];
        $group->cities = $validated['cities'];
        $group->save();

        foreach ($validated['vehicles'] as $vr) {
            $rate = new RateCityGroupVehicleRate();
            $rate->group_id = $group->id;
            $rate->vehicle_id = $vr['vehicle_id'];
            $rate->distance_rates = self::nRates($vr['distance_rates'] ?? []);
            $rate->waiting_time_rates = self::nTimeRates($vr['waiting_time_rates'] ?? []);
            $rate->gratuity = $vr['gratuity'] ?? 0;
            $rate->base_rate = $vr['base_rate'] ?? 0;
            $rate->save();
        }


        return response()->json([
            'id' => $group->id,
            'message' => 'Group created',
        ]);
    }

    public function update($id, Request $request)
    {
        $group = RateCityGroup::findOrFail($id);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'cities' => 'sometimes|required|array|min:1',
            'cities.*.place_id' => 'required_with:cities|string|max:128',
            'cities.*.name' => 'required_with:cities|string|max:255',
            'vehicles' => 'sometimes|required|array|min:1',
            'vehicles.*.vehicle_id' => 'required_with:vehicles|exists:vehicles,id',
            'vehicles.*.distance_rates' => 'array',
            'vehicles.*.waiting_time_rates' => 'array',
            'vehicles.*.gratuity' => 'nullable|numeric',
            'vehicles.*.base_rate' => 'nullable|numeric',
        ]);

        if (array_key_exists('name', $validated)) {
            $group->name = $validated['name'];
        }
        if (array_key_exists('cities', $validated)) {
            $group->cities = $validated['cities'];
        }
        $group->save();

        if (array_key_exists('vehicles', $validated)) {
            RateCityGroupVehicleRate::where('group_id', $group->id)->delete();
            foreach ($validated['vehicles'] as $vr) {
                $rate = new RateCityGroupVehicleRate();
                $rate->group_id = $group->id;
                $rate->vehicle_id = $vr['vehicle_id'];
                $rate->distance_rates = self::nRates($vr['distance_rates'] ?? []);
                $rate->waiting_time_rates = self::nTimeRates($vr['waiting_time_rates'] ?? []);
                $rate->gratuity = $vr['gratuity'] ?? 0;
                $rate->base_rate = $vr['base_rate'] ?? 0;
                $rate->save();
            }
        }


        return response()->json([
            'message' => 'Group updated',
        ]);
    }

    public function destroy($id)
    {
        $group = RateCityGroup::findOrFail($id);
        RateCityGroupVehicleRate::where('group_id', $group->id)->delete();
        $group->delete();
        return response()->json([
            'message' => 'Group deleted',
        ]);
    }

}

