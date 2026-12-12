<?php

namespace App\Http\Controllers;

use App\Services\GeminiService;
use App\Services\MatchHashService;
use Illuminate\Support\Facades\DB;
use Parsedown;

class AIController extends Controller
{
    /**
     * 查看 AI 分析（只讀取快取，不呼叫 API）
     */
    public function show(int $id, MatchHashService $hashService)
    {
        $user = auth()->user();

        if (!$user->team) {
            abort(403, '你尚未加入任何隊伍');
        }

        $match = DB::table('match_records')
            ->where('id', $id)
            ->where('team', $user->team)
            ->first();

        if (!$match) {
            abort(404, '找不到這場比賽');
        }

        // 重新計算目前比賽資料的 Hash
        $currentHash = $hashService->calculate($match);

        // 比較資料庫 Hash 與目前 Hash
        $hasAnalysis = !empty($match->ai_analysis);

        $isValid = $hasAnalysis
            && !empty($match->data_hash)
            && hash_equals($match->data_hash, $currentHash);

        // 只有 Hash 一致才顯示分析報告
        $analysisHtml = null;

        if ($isValid) {
            $parsedown = new Parsedown();
            $parsedown->setSafeMode(true);

            $analysisHtml = $parsedown->text(
                $match->ai_analysis
            );
        }

        return view('match-analysis', [
            'match' => $match,
            'analysis' => $analysisHtml,
            'isValid' => $isValid,
            'hasAnalysis' => $hasAnalysis,
        ]);
    }

    /**
     * 教練手動要求重新分析（會呼叫 Gemini）
     */
    public function regenerate(
        int $id,
        GeminiService $gemini,
        MatchHashService $hashService
    ) {
        $user = auth()->user();

        if (!$user->team) {
            abort(403, '你尚未加入任何隊伍');
        }

        $match = DB::table('match_records')
            ->where('id', $id)
            ->where('team', $user->team)
            ->first();

        if (!$match) {
            abort(404, '找不到這場比賽');
        }

        // 先取得目前資料的 Hash
        $currentHash = $hashService->calculate($match);

        // 只有這個方法會呼叫 Gemini
        $analysis = $gemini->analyzeMatch((array) $match);

        // 儲存最新分析與 Hash
        DB::table('match_records')
            ->where('id', $id)
            ->update([
                'data_hash' => $currentHash,
                'ai_analysis' => $analysis,
                'ai_analyzed_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('match.analysis.show', $id)
            ->with('success', 'AI 分析已更新！')
            ->with('useAPI', '已使用 API 分析');
    }
}
