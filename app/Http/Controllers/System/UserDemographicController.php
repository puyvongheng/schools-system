<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\UserInformation\cambodia_geography\Province;
use App\Models\UserInformation\UserInformation;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserDemographicController extends Controller
{
    public function index(Request $request)
    {
        $addressRelation = $request->input('address_type', 'current') === 'birth' ? 'birthAddress' : 'currentAddress';

        $query = UserInformation::with([
            'currentAddress.provinceModel',
            'currentAddress.districtModel',
            'currentAddress.communeModel',
            'currentAddress.villageModel',
            'birthAddress.provinceModel',
            'birthAddress.districtModel',
            'birthAddress.communeModel',
            'birthAddress.villageModel',
            'student',
            'teacher',
        ]);

        // Filter by user type
        if ($request->filled('user_type')) {
            if ($request->user_type === 'student') {
                $query->whereHas('student');
            } elseif ($request->user_type === 'teacher') {
                $query->whereHas('teacher');
            } elseif ($request->user_type === 'general') {
                $query->doesntHave('student')->doesntHave('teacher');
            }
        }

        // Filter by search (name/phone)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('latin_first_name', 'like', "%{$search}%")
                    ->orWhere('latin_last_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Geolocation Filters
        if ($request->filled('province')) {
            $query->whereHas($addressRelation, function ($q) use ($request) {
                $q->where('province', $request->province);
            });
        }
        if ($request->filled('district')) {
            $query->whereHas($addressRelation, function ($q) use ($request) {
                $q->where('district', $request->district);
            });
        }
        if ($request->filled('commune')) {
            $query->whereHas($addressRelation, function ($q) use ($request) {
                $q->where('commune', $request->commune);
            });
        }
        if ($request->filled('village')) {
            $query->whereHas($addressRelation, function ($q) use ($request) {
                $q->where('village', $request->village);
            });
        }

        // Sorting
        $sortField = $request->input('sort_field', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        // Simple sorting for base fields
        if (in_array($sortField, ['first_name', 'last_name', 'phone', 'created_at'])) {
            $query->orderBy($sortField, $sortOrder === 'ascend' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $perPage = $request->input('per_page', 15);
        $users = $query->paginate($perPage)->withQueryString();

        // Pass initial provinces to the view
        $provinces = Province::select('code', 'khmer', 'english')->get();

        return Inertia::render('System/Demographics/Index', [
            'users' => $users,
            'filters' => $request->only([
                'search', 'user_type', 'address_type', 'province', 'district', 'commune', 'village', 'sort_field', 'sort_order', 'per_page',
            ]),
            'provinces' => $provinces,
        ]);
    }

    public function map(Request $request)
    {
        $addressRelation = $request->input('address_type', 'current') === 'birth' ? 'birthAddress' : 'currentAddress';

        $query = UserInformation::with([$addressRelation]);

        // Filter by user type
        if ($request->filled('user_type')) {
            if ($request->user_type === 'student') {
                $query->whereHas('student');
            } elseif ($request->user_type === 'teacher') {
                $query->whereHas('teacher');
            } elseif ($request->user_type === 'general') {
                $query->doesntHave('student')->doesntHave('teacher');
            }
        }

        // Geographic filters on the selected address relationship
        if ($request->filled('province')) {
            $query->whereHas($addressRelation, fn ($q) => $q->where('province', $request->province));
        }
        if ($request->filled('district')) {
            $query->whereHas($addressRelation, fn ($q) => $q->where('district', $request->district));
        }
        if ($request->filled('commune')) {
            $query->whereHas($addressRelation, fn ($q) => $q->where('commune', $request->commune));
        }
        if ($request->filled('village')) {
            $query->whereHas($addressRelation, fn ($q) => $q->where('village', $request->village));
        }

        $users = $query->get();

        // Aggregate data grouped by province with gender breakdown and district sub-breakdown
        $provinceData = [];
        foreach ($users as $user) {
            $address = $addressRelation === 'birthAddress' ? $user->birthAddress : $user->currentAddress;
            if (! $address || ! $address->province) {
                continue;
            }

            $provinceCode = $address->province;
            $districtCode = $address->district ?? 'unknown';
            $gender = $user->gender ?? 'other';

            if (! isset($provinceData[$provinceCode])) {
                $provinceData[$provinceCode] = [
                    'total' => 0,
                    'male' => 0,
                    'female' => 0,
                    'other' => 0,
                    'districts' => [],
                ];
            }

            $provinceData[$provinceCode]['total']++;
            if ($gender === 'male') {
                $provinceData[$provinceCode]['male']++;
            } elseif ($gender === 'female') {
                $provinceData[$provinceCode]['female']++;
            } else {
                $provinceData[$provinceCode]['other']++;
            }

            // Track district breakdown
            if (! isset($provinceData[$provinceCode]['districts'][$districtCode])) {
                $provinceData[$provinceCode]['districts'][$districtCode] = [
                    'code' => $districtCode,
                    'total' => 0,
                    'male' => 0,
                    'female' => 0,
                    'other' => 0,
                ];
            }
            $provinceData[$provinceCode]['districts'][$districtCode]['total']++;
            if ($gender === 'male') {
                $provinceData[$provinceCode]['districts'][$districtCode]['male']++;
            } elseif ($gender === 'female') {
                $provinceData[$provinceCode]['districts'][$districtCode]['female']++;
            } else {
                $provinceData[$provinceCode]['districts'][$districtCode]['other']++;
            }
        }

        // Load district names for the codes we have
        $allDistrictCodes = [];
        foreach ($provinceData as $pd) {
            $allDistrictCodes = array_merge($allDistrictCodes, array_keys($pd['districts']));
        }
        $districtNames = \App\Models\UserInformation\cambodia_geography\District::whereIn('code', $allDistrictCodes)
            ->pluck('khmer', 'code');

        // Get provinces with coordinates and merge in user data
        $provinces = Province::whereNotNull('latitude')->whereNotNull('longitudes')->get();
        $mapData = [];
        foreach ($provinces as $province) {
            if (! isset($provinceData[$province->code])) {
                continue;
            }
            $pd = $provinceData[$province->code];

            // Attach district names
            $districts = [];
            foreach ($pd['districts'] as $distCode => $distData) {
                $districts[] = array_merge($distData, [
                    'name' => $districtNames[$distCode] ?? $distCode,
                ]);
            }
            // Sort districts by total desc
            usort($districts, fn ($a, $b) => $b['total'] - $a['total']);

            $mapData[] = [
                'code' => $province->code,
                'khmer' => $province->khmer,
                'english' => $province->english,
                'latitude' => $province->latitude,
                'longitude' => $province->longitudes,
                'total' => $pd['total'],
                'male' => $pd['male'],
                'female' => $pd['female'],
                'other' => $pd['other'],
                'districts' => $districts,
            ];
        }

        // Pass provinces list for the cascading filter dropdowns
        $allProvinces = Province::select('code', 'khmer', 'english')->get();

        return Inertia::render('System/Demographics/Map', [
            'mapData' => $mapData,
            'filters' => $request->only(['user_type', 'address_type', 'province', 'district', 'commune', 'village']),
            'provinces' => $allProvinces,
        ]);
    }
}
