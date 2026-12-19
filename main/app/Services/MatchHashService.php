<?php

namespace App\Services;

class MatchHashService
{
    public function calculate(object|array $match): string
    {
        $get = fn (string $key) => is_array($match)
            ? ($match[$key] ?? null)
            : ($match->{$key} ?? null);

        $setsData = $get('sets_data');

        if (is_string($setsData)) {
            $setsData = json_decode($setsData, true, 512, JSON_THROW_ON_ERROR);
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

        // 統一所有關聯陣列的鍵值順序，再計算 Hash
        $hashSource = $this->normalizeArray($hashSource);

        $json = json_encode(
            $hashSource,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
        );

        return hash('sha256', $json);
    }

    /**
     * 關聯陣列依照 Key 排序，索引陣列保留原本順序。
     */
    private function normalizeArray(array $data): array
    {
        if (array_is_list($data)) {
            return array_map(function ($value) {
                return is_array($value)
                    ? $this->normalizeArray($value)
                    : $value;
            }, $data);
        }

        ksort($data, SORT_STRING);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->normalizeArray($value);
            }
        }

        return $data;
    }
}
