<?php

namespace App\Services;

use Gemini\Laravel\Facades\Gemini;

class GeminiService
{
    public function analyzeMatch(array $matchData): string
    {
        $data = json_encode(
            $matchData,
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );

        $prompt = <<<PROMPT
你是一位專業的排球助理教練。

請根據以下比賽紀錄進行分析：

{$data}

請使用繁體中文，依照以下架構回答：

1. 比賽結果摘要
2. 比賽表現分析
3. 值得保持的優點
4. 需要改善的地方
5. 後續訓練建議

重要規則：
- 只能根據提供的資料進行分析。
- 不可以自行捏造球員表現或技術統計。
- 如果資料不足，請明確說明無法判斷的部分。
- 將推測與已知事實區分。
PROMPT;

        $response = Gemini::generativeModel(
            model: 'gemini-3.5-flash-lite'
        )->generateContent($prompt);

        return $response->text();
    }
}
