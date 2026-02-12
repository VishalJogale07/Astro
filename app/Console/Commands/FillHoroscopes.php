<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\HoroscopeService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FillHoroscopes extends Command
{
    // This is the command you run via terminal: php artisan app:fill-horoscopes
    protected $signature = 'app:fill-horoscopes';
    protected $description = 'Generate and fill missing horoscopes using OpenAI';

    public function handle(HoroscopeService $service)
    {
        $timezone = config('app.timezone', 'Asia/Kolkata');
        $today = Carbon::now($timezone)->format('Y-m-d');

        $this->info("Starting horoscope fill for $today...");

        // 1. Ensure the Day Row exists in astdaytable
        DB::table('astdaytable')->insertOrIgnore([
            'CurrentDate' => $today,
            'Prepared' => 0
        ]);

        $dayRow = DB::table('astdaytable')->where('CurrentDate', $today)->first();

        if ($dayRow->Prepared) {
            $this->info("Day already prepared. Skipping.");
            return;
        }

        $signs = DB::table('astsigns')->get();
        $options = DB::table('astoptions')->get();

        foreach ($signs as $sign) {
            $this->info("Processing Sign: {$sign->SignEng}");

            // --- A. Handle MAIN Horoscope (asttransdaily) ---
            $dailyMain = DB::table('asttransdaily')
                ->updateOrInsert(
                    ['DayID' => $dayRow->DayID, 'SignID' => $sign->SignID],
                    [
                        'AstEng' => $service->generate([
                            'signEng' => $sign->SignEng,
                            'period' => 'today',
                            'optionEng' => 'Daily Horoscope',
                            'lang' => 'English'
                        ]),
                        'AstHin' => $service->generate([
                            'signEng' => $sign->SignEng,
                            'period' => 'today',
                            'optionEng' => 'Daily Horoscope',
                            'lang' => 'Hindi'
                        ])
                    ]
                );

            $dailyRow = DB::table('asttransdaily')
                ->where('DayID', $dayRow->DayID)
                ->where('SignID', $sign->SignID)
                ->first();

            // --- B. Handle OPTIONS (Love, Career, etc. in asttransoptionsdaily) ---
            foreach ($options as $option) {
                $this->line("  - Option: {$option->OptionEng}");
                
                DB::table('asttransoptionsdaily')->updateOrInsert(
                    [
                        'AstTransDailyID' => $dailyRow->AstTransDailyID,
                        'OptionID' => $option->OptionID
                    ],
                    [
                        'AstEng' => $service->generate([
                            'signEng' => $sign->SignEng,
                            'period' => 'today',
                            'optionEng' => $option->OptionEng,
                            'lang' => 'English'
                        ]),
                        'AstHin' => $service->generate([
                            'signEng' => $sign->SignEng,
                            'period' => 'today',
                            'optionEng' => $option->OptionEng,
                            'lang' => 'Hindi'
                        ])
                    ]
                );
            }
        }

        // Mark as Prepared
        DB::table('astdaytable')->where('DayID', $dayRow->DayID)->update(['Prepared' => 1]);
        $this->info("Success: Horoscopes for $today are ready.");
    }
}
