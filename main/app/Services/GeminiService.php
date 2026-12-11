<?php

namespace App\Services;

use Gemini\Laravel\Facades\Gemini;
use Throwable;

class GeminiService
{
    public function analyzeMatch(array $matchData): string
    {
        try {
            $data = json_encode(
                $matchData,
                JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
            );

            $prompt = <<<PROMPT
你是一位專業的排球助理教練。

請根據以下比賽紀錄進行分析：

{$data}

請使用繁體中文，提供：
1. 比賽結果摘要
2. 比賽表現分析
3. 值得保持的優點
4. 需要改善的地方
5. 後續訓練建議

只能根據提供的資料分析，不可捏造數據。
PROMPT;

            $response = Gemini::generativeModel(
                model: 'gemini-3.5-flash-lite'
            )->generateContent($prompt);

            $text = '';

            foreach ($response->parts() as $part) {
                if ($part->text !== null) {
                    $text .= $part->text;
                }
            }

            if (trim($text) === '') {
                throw new \RuntimeException('AI 沒有回傳可讀取的文字內容。');
            }

            return $text;

        } catch (Throwable $e) {
            report($e);

            throw new \RuntimeException(
                '目前 AI 服務繁忙，請稍後再試。'
            );
        }
    }
}