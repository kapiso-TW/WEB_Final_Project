<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MatchRecController extends Controller
{
    public function show()
    {
        $userTeam = Auth::user()->team ?? null;

        // 1. 撈取登入者所屬隊伍的比賽紀錄
        $records = DB::table('match_records')
            ->when($userTeam, function ($query, $userTeam) {
                return $query->where('team', $userTeam);
            })
            ->orderByDesc('match_date')
            ->orderByDesc('id')
            ->get();

        // 2. 將 sets_data 從 JSON 字串解回陣列
        foreach ($records as $record) {
            $record->sets_data = json_decode($record->sets_data, true) ?? [];
        }

        // 3. 撈取同隊球員名單（供 datalist 自動提示）
        $players = DB::table('users')
            ->when($userTeam, function ($query, $userTeam) {
                return $query->where('team', $userTeam);
            })
            ->get();

        return view('matchrec', compact('records', 'players'));
    }

    public function store(Request $request)
    {
        // 後端完整驗證（完全對齊你 Blade 的欄位名稱與上限）
        $validated = $request->validate([
            'match_date' => ['required', 'date'],
            'tournament' => ['required', 'string', 'max:255'],
            'category'   => ['required', 'string', 'max:255'],
            'opponent'   => ['required', 'string', 'max:255'],
            'sets'       => ['required', 'array', 'min:1', 'max:5'],
            'sets.*.score_us'   => ['required', 'integer', 'min:0', 'max:999'],
            'sets.*.score_them' => ['required', 'integer', 'min:0', 'max:999'],
            'sets.*.players'    => ['nullable', 'array'],
            'sets.*.players.*.name'        => ['nullable', 'string', 'max:255'],
            'sets.*.players.*.number'      => ['nullable', 'string', 'max:20'],
            'sets.*.players.*.serve_win'   => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.serve_err'   => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.serve_total' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.receive_win' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.receive_err' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.receive_total' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.set_win'     => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.set_err'     => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.set_total' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.attack_win'  => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.attack_err'  => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.attack_total' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.block_win'   => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.block_err'   => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.block_total' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.def_win'     => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.def_err'     => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets.*.players.*.def_total' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $setsWon = 0;
        $setsLost = 0;
        $totalUs = 0;
        $totalThem = 0;
        $cleanedSets = [];

        foreach ($validated['sets'] as $setIndex => $set) {
            $scoreUs = (int) $set['score_us'];
            $scoreThem = (int) $set['score_them'];

            // 統計整場勝敗局與總得分
            $totalUs += $scoreUs;
            $totalThem += $scoreThem;
            if ($scoreUs > $scoreThem) {
                $setsWon++;
            } elseif ($scoreUs < $scoreThem) {
                $setsLost++;
            }

            // 過濾沒填寫球員姓名的空白列，並整理背號與 12 項數據
            $players = collect($set['players'] ?? [])
                ->filter(fn($p) => !empty(trim($p['name'] ?? '')))
                ->map(function ($player, $playerIndex) use ($setIndex) {
                    $stats = [
                        'name' => trim($player['name']),
                        'number' => trim($player['number'] ?? ''),
                    ];

                    $metrics = ['serve' => '發球', 'receive' => '接發', 'set' => '舉球',
                        'attack' => '攻擊', 'block' => '攔網', 'def' => '防守'];

                    foreach ($metrics as $metric => $label) {
                        $wins = (int) ($player[$metric . '_win'] ?? 0);
                        $stats[$metric . '_win'] = $wins;
                        $total = $player[$metric . '_total'] ?? null;
                        if ($total !== null && (int) $total < $wins) {
                            throw ValidationException::withMessages([
                                "sets.$setIndex.players.$playerIndex.{$metric}_total" => "{$label}的總嘗試次數不能少於成功次數。",
                            ]);
                        }

                        $key = $total === null ? $metric . '_err' : $metric . '_total';
                        $stats[$key] = (int) ($total ?? $player[$key] ?? 0);
                    }

                    return $stats;
                })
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
            'tournament'       => $validated['tournament'],
            'category'         => $validated['category'],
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