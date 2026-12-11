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
        // 後端完整驗證（統一為 _win 成功次數 與 _total 總嘗試次數）
        $validated = $request->validate(
            [
                'match_date' => ['required', 'date'],
                'tournament' => ['required', 'string', 'max:255'],
                'category'   => ['required', 'string', 'max:255'],
                'opponent'   => ['required', 'string', 'max:255'],
                'sets'       => ['required', 'array', 'min:1', 'max:5'],
                'sets.*.score_us'   => ['required', 'integer', 'between:0,999'],
                'sets.*.score_them' => ['required', 'integer', 'between:0,999'],
                'sets.*.players'    => ['nullable', 'array'],
                'sets.*.players.*.name'          => ['nullable', 'string', 'max:255'],
                'sets.*.players.*.number'        => ['nullable', 'string', 'max:20'],
                'sets.*.players.*.serve_win'     => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.serve_total'   => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.receive_win'   => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.receive_total' => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.set_win'       => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.set_total'     => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.attack_win'    => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.attack_total'  => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.block_win'     => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.block_total'   => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.def_win'       => ['nullable', 'integer', 'between:0,999'],
                'sets.*.players.*.def_total'     => ['nullable', 'integer', 'between:0,999'],
            ],
            [
                'match_date.required' => '請選擇比賽日期',
                'match_date.date'     => '比賽日期格式不正確',
                'tournament.required' => '請輸入賽事名稱',
                'category.required'   => '請輸入組別',
                'opponent.required'   => '請輸入對手隊伍名稱',
                'sets.required'       => '至少要有一局比賽紀錄',
                'sets.*.score_us.required'   => '請輸入本隊得分',
                'sets.*.score_us.between'    => '本隊得分必須介於 0 到 999',
                'sets.*.score_them.required' => '請輸入對手得分',
                'sets.*.score_them.between'  => '對手得分必須介於 0 到 999',
                'sets.*.players.*.serve_win.between'     => '發球成功次數必須介於 0 到 999',
                'sets.*.players.*.serve_total.between'   => '發球總嘗試次數必須介於 0 到 999',
                'sets.*.players.*.receive_win.between'   => '接發成功次數必須介於 0 到 999',
                'sets.*.players.*.receive_total.between' => '接發總嘗試次數必須介於 0 到 999',
                'sets.*.players.*.set_win.between'       => '舉球成功次數必須介於 0 到 999',
                'sets.*.players.*.set_total.between'     => '舉球總嘗試次數必須介於 0 到 999',
                'sets.*.players.*.attack_win.between'    => '攻擊成功次數必須介於 0 到 999',
                'sets.*.players.*.attack_total.between'  => '攻擊總嘗試次數必須介於 0 到 999',
                'sets.*.players.*.block_win.between'     => '攔網成功次數必須介於 0 到 999',
                'sets.*.players.*.block_total.between'   => '攔網總嘗試次數必須介於 0 到 999',
                'sets.*.players.*.def_win.between'       => '防守成功次數必須介於 0 到 999',
                'sets.*.players.*.def_total.between'     => '防守總嘗試次數必須介於 0 到 999',
            ]
        );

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

            // 過濾沒填寫球員姓名的空白列，並整理背號與 12 項數據（成功 / 總嘗試）
            $players = collect($set['players'] ?? [])
                ->filter(fn($p) => !empty(trim($p['name'] ?? '')))
                ->map(function ($player, $playerIndex) use ($setIndex) {
                    $stats = [
                        'name'   => trim($player['name']),
                        'number' => trim($player['number'] ?? ''),
                    ];

                    $metrics = [
                        'serve'   => '發球',
                        'receive' => '接發',
                        'set'     => '舉球',
                        'attack'  => '攻擊',
                        'block'   => '攔網',
                        'def'     => '防守',
                    ];

                    foreach ($metrics as $metric => $label) {
                        $wins  = (int) ($player[$metric . '_win'] ?? 0);
                        $total = (int) ($player[$metric . '_total'] ?? 0);

                        if ($total < $wins) {
                            throw ValidationException::withMessages([
                                "sets.$setIndex.players.$playerIndex.{$metric}_total" => "{$label}的總嘗試次數不能少於成功次數。",
                            ]);
                        }

                        $stats[$metric . '_win']   = $wins;
                        $stats[$metric . '_total'] = $total;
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