<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Gọi REST API Google Gemini (generateContent) và trả về JSON đã parse.
 * Cấu hình trong .env: GEMINI_API_KEY, GEMINI_MODEL.
 */
class GeminiClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @return array<string, mixed>
     */
    public function generateJson(string $systemPrompt, string $userPrompt): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Chưa cấu hình GEMINI_API_KEY.');
        }

        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');
        $url = rtrim(config('services.gemini.base_url'), '/')."/models/{$model}:generateContent";

        $response = Http::timeout((int) config('services.gemini.timeout', 30))
            ->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->acceptJson()
            ->post($url, [
                'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Gemini API lỗi '.$response->status().': '.$response->body());
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text)) {
            throw new RuntimeException('Gemini không trả về nội dung.');
        }

        // Phòng trường hợp model bọc JSON trong ```json ... ```
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($text)));
        $data = json_decode($text, true);

        if (! is_array($data)) {
            throw new RuntimeException('Không parse được JSON từ Gemini: '.$text);
        }

        return $data;
    }
}
