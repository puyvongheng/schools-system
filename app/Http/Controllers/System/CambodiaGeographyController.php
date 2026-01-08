<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class CambodiaGeographyController extends Controller
{
    // 🏙️ Province List
    public function provinces()
    {
        // ប្រើ rememberForever គឺ Cache ជាប់រហូតទាល់តែយើង Clear
        return Cache::rememberForever('geo_provinces', function () {
            return DB::table('tb_province')
                ->orderBy('code')
                ->get();
        });
    }

    // 🏘️ District by Province
    public function districts($province_code = null)
    {
        $key = $province_code ? "geo_districts_{$province_code}" : "geo_districts_all";

        return Cache::rememberForever($key, function () use ($province_code) {
            $query = DB::table('tb_district')->orderBy('code');

            if ($province_code) {
                $query->where('province_code', $province_code);
            }

            return $query->get();
        });
    }

    // 🏡 Commune by District
    public function communes($district_code = null)
    {
        $key = $district_code ? "geo_communes_{$district_code}" : "geo_communes_all";

        return Cache::rememberForever($key, function () use ($district_code) {
            $query = DB::table('tb_commune')->orderBy('code');

            if ($district_code) {
                $query->where('district_code', $district_code);
            }

            return $query->get();
        });
    }

    // 🏠 Village by Commune
    public function villages($commune_code = null)
    {
        $key = $commune_code ? "geo_villages_{$commune_code}" : "geo_villages_all";

        return Cache::rememberForever($key, function () use ($commune_code) {
            $query = DB::table('tb_village')->orderBy('code');

            if ($commune_code) {
                $query->where('commune_code', $commune_code);
            }

            return $query->get();
        });
    }
}
