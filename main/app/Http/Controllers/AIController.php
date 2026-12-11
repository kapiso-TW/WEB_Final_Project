<?php

namespace App\Http\Controllers;

use App\Services\GeminiService;
use Illuminate\Support\Facades\DB;

class AIController extends Controller
{
    public function analyze(int $id, GeminiService $gemini)
    {
        $user = auth()->user();

        // 確認使用者有隊伍
        if (!$user->team) {
            abort(403, '你尚未加入任何隊伍');
        }

        // 只允許分析自己隊伍的比賽
        $match = DB::table('match_records')
            ->where('id', $id)
            ->where('team', $user->team)
            ->first();

        if (!$match) {
            abort(404, '找不到這場比賽');
        }

        // 將比賽資料交給 Gemini
        $analysis = $gemini->analyzeMatch(
            (array) $match
        );

        return view('match-analysis', [
            'match' => $match,
            'analysis' => $analysis,
        ]);
    }
}
