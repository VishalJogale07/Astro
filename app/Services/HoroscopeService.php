<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class HoroscopeService {
    public function generate($params) {
        $apiKey = DB::table('astconfig')->where('ConfigName', 'OPENAI_API_KEY')->value('ConfigVal');
        
        $isHindi = str_contains(strtolower($params['lang']), 'hindi');
        $systemMsg = "You write astrology content for a mobile app. Positive and practical. No medical advice.";
        
        $userPrompt = "SIGN: {$params['signEng']}\nOPTION: {$params['optionEng']}\nLANGUAGE: {$params['lang']}\n";
        $userPrompt .= $isHindi ? "Output 100% Hindi in Devanagari. No English words. Use Hindi digits (०-९)." : "Natural English.";

        try {
            $response = Http::withToken($apiKey)->timeout(20)->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.openai.model', 'gpt-4o-mini'),
                'messages' => [
                    ['role' => 'system', 'content' => $systemMsg],
                    ['role' => 'user', 'content' => $userPrompt]
                ],
                'temperature' => 0.6
            ]);

            $text = $response->json('choices.0.message.content');
            return trim($text);
        } catch (\Exception $e) {
            return $this->fallbackText($params);
        }
    }

    private function fallbackText($params) {
        // Simple deterministic fallback logic
        return "Stay focused on your goals today.";
    }
}