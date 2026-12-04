<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MatchRecController extends Controller
{
    public function show()
    {
        $userTeam = Auth::user()->team ?? null;

        // 1. 只撈取登入者所屬隊伍的比賽紀錄
        $records = DB::table('match_records')
            ->when($userTeam, function ($query, $userTeam) {
                return $query->where('team', $userTeam);
            })
            ->orderByDesc('match_date')
            ->orderByDesc('id')
            ->get();

        // 2. 將每筆紀錄的 sets_data 從 JSON 字串解開成陣列，方便前端直接跑迴圈
        foreach ($records as $record) {
            $record->sets_data = json_decode($record->sets_data, true) ?? [];
        }

        // 3. 撈取同隊球員名單供前端輸入表單使用
        $players = DB::table('users')
            ->when($userTeam, function ($query, $userTeam) {
                return $query->where('team', $userTeam);
            })
            ->get();

        return view('matchrec', compact('records', 'players'));
    }

    public function store(Request $request)
    {
        // 後端完整驗證（包含各局比分與球員 6 項數據的整數防呆）
        $validated = $request->validate([
            'match_date' => ['required', 'date'],
            'tournament' => ['nullable', 'string', 'max:50'],
            'round_tag'  => ['nullable', 'string', 'max:30'],
            'category'   => ['nullable', 'string', 'max:30'],
            'opponent'   => ['required', 'string', 'max:255'],
            'sets'       => ['required', 'array', 'min:1', 'max:5'],
            'sets.*.score_us'   => ['required', 'integer', 'min:0'],
            'sets.*.score_them' => ['required', 'integer', 'min:0'],
            'sets.*.players'    => ['nullable', 'array'],
            'sets.*.players.*.name'       => ['nullable', 'string', 'max:50'],
            'sets.*.players.*.serve_win'  => ['nullable', 'integer', 'min:0'],
            'sets.*.players.*.serve_err'  => ['nullable', 'integer', 'min:0'],
            'sets.*.players.*.attack_win' => ['nullable', 'integer', 'min:0'],
            'sets.*.players.*.attack_err' => ['nullable', 'integer', 'min:0'],
            'sets.*.players.*.block_win'  => ['nullable', 'integer', 'min:0'],
            'sets.*.players.*.def_err'    => ['nullable', 'integer', 'min:0'],
        ]);

        $setsWon = 0;
        $setsLost = 0;
        $totalUs = 0;
        $totalThem = 0;
        $cleanedSets = [];

        foreach ($validated['sets'] as $set) {
            $scoreUs = (int) $set['score_us'];
            $scoreThem = (int) $set['score_them'];

            // 統計整場總得分與勝敗局數
            $totalUs += $scoreUs;
            $totalThem += $scoreThem;
            if ($scoreUs > $scoreThem) {
                $setsWon++;
            } elseif ($scoreUs < $scoreThem) {
                $setsLost++;
            }

            // 沿用你原本的寫法：過濾掉沒有填寫球員姓名的空白列
            $players = collect($set['players'] ?? [])
                ->filter(fn($p) => !empty(trim($p['name'] ?? '')))
                ->map(fn($p) => [
                    'name'       => trim($p['name']),
                    'serve_win'  => (int) ($p['serve_win'] ?? 0),
                    'serve_err'  => (int) ($p['serve_err'] ?? 0),
                    'attack_win' => (int) ($p['attack_win'] ?? 0),
                    'attack_err' => (int) ($p['attack_err'] ?? 0),
                    'block_win'  => (int) ($p['block_win'] ?? 0),
                    'def_err'    => (int) ($p['def_err'] ?? 0),
                ])
                ->values()
                ->all();

            $cleanedSets[] = [
                'score_us'   => $scoreUs,
                'score_them' => $scoreThem,
                'players'    => $players,
            ];
        }

        DB::table('match_records')->insert([
            'team'             => Auth::user()->team ?? $request->input('team'),
            'match_date'       => $validated['match_date'],
            'tournament'       => $validated['tournament'] ?? null,
            'round_tag'        => $validated['round_tag'] ?? null,
            'category'         => $validated['category'] ?? null,
            'opponent'         => $validated['opponent'],
            'sets_won'         => $setsWon,
            'sets_lost'        => $setsLost,
            'total_score_us'   => $totalUs,
            'total_score_them' => $totalThem,
            'sets_data'        => json_encode($cleanedSets, JSON_UNESCAPED_UNICODE),
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        return redirect()
            ->route('matchrec')
            ->with('success', '比賽紀錄已儲存');
    }
}