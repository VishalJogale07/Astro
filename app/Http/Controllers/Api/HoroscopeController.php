<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HoroscopeController extends Controller {
    
    /**
     * Health check for DB and API connectivity
     */
    public function getHealth() {
        return response()->json([
            'ok' => true,
            'db' => DB::connection()->getPdo() ? true : false,
            'time' => now()->toIso8601String()
        ]);
    }

    /**
     * Fetch MAIN horoscope (Daily, Weekly, or Yearly)
     */
    public function getMain(Request $request) {
        $sign = ucfirst(strtolower($request->query('sign')));
        $period = strtolower($request->query('period', 'today'));
        $lang = str_contains($request->query('lang'), 'hi') ? 'AstHin' : 'AstEng';
        $timezone = $request->query('timezone', 'Asia/Kolkata');
        $today = Carbon::now($timezone)->format('Y-m-d');

        if ($period === 'today') {
            // Fetch from Daily Tables
            $data = DB::table('asttransdaily as td')
                ->join('astsigns as s', 'td.SignID', '=', 's.SignID')
                ->join('astdaytable as d', 'td.DayID', '=', 'd.DayID')
                ->where('s.SignEng', $sign)
                ->where('d.CurrentDate', $today)
                ->select("td.$lang as text")
                ->first();
        } else {
            // Fetch from Period Tables (Weekly/Yearly)
            $pName = ($period === 'weekly' || $period === 'week') ? 'Weekly' : 'Yearly';
            $data = DB::table('asttransperiod as tp')
                ->join('astsigns as s', 'tp.SignID', '=', 's.SignID')
                ->join('astperiod as p', 'tp.PeriodID', '=', 'p.PeriodID')
                ->where('s.SignEng', $sign)
                ->where('p.Period', $pName)
                ->where('p.FromDate', '<=', $today)
                ->where('p.ToDate', '>=', $today)
                ->select("tp.$lang as text")
                ->first();
        }

        return response()->json([
            'ok' => true,
            'sign' => $sign,
            'period' => $period,
            'text' => $data->text ?? "Horoscope not found."
        ]);
    }

    /**
     * Fetch OPTION horoscopes (Love, Career, Health, etc.)
     */
    public function getOption(Request $request) {
        $categoryMap = [
            'love' => 'Love And Relationship',
            'career' => 'Career',
            'health' => 'Health',
            'lucky-number' => 'Lucky Number',
            'lucky-color' => 'Lucky Color',
            'match' => "Today's Best Match"
        ];

        $optionEng = $categoryMap[strtolower($request->category)] ?? null;
        if (!$optionEng) {
            return response()->json(['ok' => false, 'error' => 'Unknown category'], 404);
        }

        $langField = str_contains($request->lang, 'hi') ? 'od.AstHin' : 'od.AstEng';
        $timezone = $request->query('timezone', 'Asia/Kolkata');
        $today = Carbon::now($timezone)->format('Y-m-d');

        // Note: Options are currently fetched from Daily tables
        $data = DB::table('asttransoptionsdaily as od')
            ->join('astoptions as o', 'od.OptionID', '=', 'o.OptionID')
            ->join('asttransdaily as td', 'od.AstTransDailyID', '=', 'td.AstTransDailyID')
            ->join('astsigns as s', 'td.SignID', '=', 's.SignID')
            ->join('astdaytable as d', 'td.DayID', '=', 'd.DayID')
            ->where('s.SignEng', ucfirst($request->sign))
            ->where('o.OptionEng', $optionEng)
            ->where('d.CurrentDate', $today)
            ->select("$langField as text")
            ->first();

        return response()->json([
            'ok' => true, 
            'sign' => ucfirst($request->sign),
            'category' => $request->category,
            'text' => $data->text ?? 'Horoscope option not found.'
        ]);
    }
}