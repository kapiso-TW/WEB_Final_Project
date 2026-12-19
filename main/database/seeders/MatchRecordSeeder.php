<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Services\MatchHashService;

class MatchRecordSeeder extends Seeder
{
    public function run(MatchHashService $hashService): void
    {
        $user = DB::table('users')->where('email', 'test@example.com')->first();
        $team = $user->team ?? 'Test Team';

        $matchDate = '2026-12-11';
        $tournament = '全國大專排球聯賽';
        $category = '一般男子組';
        $opponent = '彰師大A隊';

        // 6 位先發球員名單（背號為 string）
        $roster = [
            ['name' => '林宇軒', 'number' => '1', 'role' => 'oh'], // 主攻
            ['name' => '陳柏翔', 'number' => '2', 'role' => 'mb'], // 副攻
            ['name' => '王家豪', 'number' => '3', 'role' => 's'],  // 舉球
            ['name' => '張子揚', 'number' => '4', 'role' => 'op'], // 舉對
            ['name' => '黃冠宇', 'number' => '5', 'role' => 'oh'], // 主攻
            ['name' => '李承翰', 'number' => '6', 'role' => 'l'],  // 自由／防守組
        ];

        // 5 局比分設定（前 4 局 25 分制、第 5 局 15 分決勝局）
        $setConfigs = [
            ['score_us' => 25, 'score_them' => 22, 'is_final' => false, 'seed_offset' => 0],
            ['score_us' => 21, 'score_them' => 25, 'is_final' => false, 'seed_offset' => 1],
            ['score_us' => 25, 'score_them' => 23, 'is_final' => false, 'seed_offset' => 2],
            ['score_us' => 23, 'score_them' => 25, 'is_final' => false, 'seed_offset' => 3],
            ['score_us' => 15, 'score_them' => 12, 'is_final' => true,  'seed_offset' => 4],
        ];

        $setsWon = 0;
        $setsLost = 0;
        $totalUs = 0;
        $totalThem = 0;
        $cleanedSets = [];

        foreach ($setConfigs as $idx => $cfg) {
            $scoreUs = (int) $cfg['score_us'];
            $scoreThem = (int) $cfg['score_them'];

            $totalUs += $scoreUs;
            $totalThem += $scoreThem;

            if ($scoreUs > $scoreThem) {
                $setsWon++;
            } elseif ($scoreUs < $scoreThem) {
                $setsLost++;
            }

            $players = [];
            foreach ($roster as $pIdx => $player) {
                $stats = $this->buildPlayerStats(
                    role: $player['role'],
                    isFinal: $cfg['is_final'],
                    variant: ($cfg['seed_offset'] + $pIdx) % 4
                );

                $players[] = array_merge([
                    'name' => $player['name'],
                    'number' => $player['number'],
                ], $stats);
            }

            $cleanedSets[] = [
                'score_us' => $scoreUs,
                'score_them' => $scoreThem,
                'players' => $players,
            ];
        }

        $uniqueKey = [
            'team' => $team,
            'match_date' => $matchDate,
            'tournament' => $tournament,
            'opponent' => $opponent,
        ];

        // 統一整理比賽資料，作為雜湊計算來源
        $hashSource = [
            'team' => $team,
            'match_date' => $matchDate,
            'tournament' => $tournament,
            'category' => $category,
            'opponent' => $opponent,
            'sets_won' => $setsWon,
            'sets_lost' => $setsLost,
            'total_score_us' => $totalUs,
            'total_score_them' => $totalThem,
            'sets_data' => $cleanedSets,
        ];

        file_put_contents(
            '/tmp/seeder_hash_debug.json',
            json_encode(
                $hashSource,
                JSON_PRETTY_PRINT |
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES |
                JSON_THROW_ON_ERROR
            )
        );

        // 計算 SHA-256
        $dataHash = $hashService->calculate($hashSource);

        // 測試用預設 AI 分析報告
        // 注意：這是預先準備的測試內容，不是即時 Gemini API 回應
        $aiAnalysis = <<<'MARKDOWN'
        # AI 比賽分析報告（測試資料）

        ## 一、比賽結果摘要

        - **對手：** 彰師大A隊
        - **賽事：** 全國大專排球聯賽
        - **比賽結果：** 3：2 勝出
        - **我方總得分：** 109 分
        - **對方總得分：** 107 分

        ### 各局比分

        | 局數 | 我方 | 對方 | 結果 |
        |---|---:|---:|---|
        | 第一局 | 25 | 22 | 勝 |
        | 第二局 | 21 | 25 | 負 |
        | 第三局 | 25 | 23 | 勝 |
        | 第四局 | 23 | 25 | 負 |
        | 第五局 | 15 | 12 | 勝 |

        ## 二、比賽表現分析

        球隊最終以 3：2 獲勝，五局中取得三局勝利。
        雙方總得分差距為 2 分，顯示這是一場比分接近的比賽。

        從測試球員數據可以觀察到：

        - 主攻與舉對位置有較多攻擊紀錄。
        - 副攻位置具有較多攔網紀錄。
        - 舉球位置有較多舉球紀錄。
        - 自由球員具有較多接發球及防守紀錄。

        以上數據是系統產生的測試資料，並非實際比賽統計。

        ## 三、後續訓練建議

        1. 加強發球穩定性，降低發球失誤。
        2. 強化接發球與後排防守。
        3. 改善攻擊手在高壓情況下的處理球能力。
        4. 加強攔網時機與手形控制。
        5. 透過實際比賽紀錄持續追蹤球員表現。

        ## 四、資料說明

        本報告為 Seeder 預先建立的展示用分析內容，
        並非 Gemini 即時生成的分析結果。
        MARKDOWN;

        $payload = [
            'category' => $category,
            'sets_won' => $setsWon,
            'sets_lost' => $setsLost,
            'total_score_us' => $totalUs,
            'total_score_them' => $totalThem,

            'sets_data' => json_encode(
                $cleanedSets,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),

            // 雜湊值
            'data_hash' => $dataHash,

            // 預先建立的測試分析報告
            'ai_analysis' => $aiAnalysis,
        ];

        $existing = DB::table('match_records')->where($uniqueKey)->first();

        if ($existing) {
            DB::table('match_records')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            DB::table('match_records')->insert(array_merge($uniqueKey, $payload));
        }
    }

    /**
     * 依球員位置與是否為決勝局產生合理的攻、守、發、接、舉 win / err / total 數據
     */
    private function buildPlayerStats(string $role, bool $isFinal, int $variant): array
    {
        $scale = $isFinal ? 0.65 : 1.0;

        $base = match ($role) {
            'oh' => [
                'serve_win' => 2, 'serve_err' => 1, 'serve_total' => 6,
                'receive_win' => 6, 'receive_err' => 1, 'receive_total' => 9,
                'set_win' => 0, 'set_err' => 0, 'set_total' => 1,
                'attack_win' => 8, 'attack_err' => 2, 'attack_total' => 16,
                'block_win' => 1, 'block_err' => 1, 'block_total' => 3,
                'def_win' => 4, 'def_err' => 1, 'def_total' => 7,
            ],
            'mb' => [
                'serve_win' => 1, 'serve_err' => 1, 'serve_total' => 5,
                'receive_win' => 1, 'receive_err' => 0, 'receive_total' => 2,
                'set_win' => 0, 'set_err' => 0, 'set_total' => 1,
                'attack_win' => 5, 'attack_err' => 1, 'attack_total' => 9,
                'block_win' => 3, 'block_err' => 1, 'block_total' => 6,
                'def_win' => 2, 'def_err' => 1, 'def_total' => 4,
            ],
            's' => [
                'serve_win' => 1, 'serve_err' => 1, 'serve_total' => 5,
                'receive_win' => 0, 'receive_err' => 0, 'receive_total' => 1,
                'set_win' => 11, 'set_err' => 1, 'set_total' => 24,
                'attack_win' => 1, 'attack_err' => 0, 'attack_total' => 3,
                'block_win' => 1, 'block_err' => 1, 'block_total' => 3,
                'def_win' => 4, 'def_err' => 1, 'def_total' => 7,
            ],
            'op' => [
                'serve_win' => 2, 'serve_err' => 1, 'serve_total' => 6,
                'receive_win' => 3, 'receive_err' => 1, 'receive_total' => 5,
                'set_win' => 1, 'set_err' => 0, 'set_total' => 2,
                'attack_win' => 7, 'attack_err' => 2, 'attack_total' => 15,
                'block_win' => 2, 'block_err' => 1, 'block_total' => 4,
                'def_win' => 3, 'def_err' => 1, 'def_total' => 5,
            ],
            default => [
                'serve_win' => 0, 'serve_err' => 0, 'serve_total' => 0,
                'receive_win' => 8, 'receive_err' => 1, 'receive_total' => 11,
                'set_win' => 2, 'set_err' => 0, 'set_total' => 4,
                'attack_win' => 0, 'attack_err' => 0, 'attack_total' => 0,
                'block_win' => 0, 'block_err' => 0, 'block_total' => 0,
                'def_win' => 7, 'def_err' => 1, 'def_total' => 10,
            ],
        };

        $delta = match ($variant) {
            1 => 1,
            2 => -1,
            3 => 2,
            default => 0,
        };

        $result = [];
        foreach (['serve', 'receive', 'set', 'attack', 'block', 'def'] as $skill) {
            $winKey = "{$skill}_win";
            $errKey = "{$skill}_err";
            $totKey = "{$skill}_total";

            $total = (int) round($base[$totKey] * $scale);
            if ($total > 0) {
                $total = max(1, $total + (in_array($skill, ['receive', 'attack', 'set'], true) ? $delta : 0));
            }

            $win = (int) round($base[$winKey] * $scale);
            $err = (int) round($base[$errKey] * $scale);

            $win = max(0, min($win, $total));
            $err = max(0, min($err, max(0, $total - $win)));

            $result[$winKey] = $win;
            $result[$errKey] = $err;
            $result[$totKey] = $total;
        }

        return $result;
    }
}