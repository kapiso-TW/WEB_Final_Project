<?php
namespace App\Services;

use JsonException;

class MatchHashService
{
    /**
     * 根據比賽原始資料計算 SHA-256
     *
     * @throws JsonException
     */
    public function calculate(object|array $match): string
    {
        // 統一支援資料庫查詢結果與陣列
        $get = fn (string $key) => is_array($match)
            ? ($match[$key] ?? null)
            : ($match->{$key} ?? null);

        // 資料庫的 JSON 欄位需要先轉回 PHP 陣列
        $setsData = $get('sets_data');

        if (is_string($setsData)) {
            $setsData = json_decode(
                $setsData,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        $hashSource = [
            'team' => $get('team'),
            'match_date' => $get('match_date'),
            'tournament' => $get('tournament'),
            'category' => $get('category'),
            'opponent' => $get('opponent'),
            'sets_won' => (int) $get('sets_won'),
            'sets_lost' => (int) $get('sets_lost'),
            'total_score_us' => (int) $get('total_score_us'),
            'total_score_them' => (int) $get('total_score_them'),
            'sets_data' => $setsData,
        ];

        $json = json_encode(
            $hashSource,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
        );

        return hash('sha256', $json);
    }
}
