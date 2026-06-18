<?php

namespace App\Services;

use App\Models\Note;
use Illuminate\Support\Facades\Http;

class NoteAiService
{
    public function summarize(string $content): string
    {
        $apiKey = config('ai.openai.api_key');

        if (filled($apiKey)) {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(30)
                ->post(rtrim(config('ai.openai.base_url'), '/') . '/chat/completions', [
                    'model' => config('ai.openai.chat_model'),
                    'temperature' => config('ai.openai.temperature'),
                    'messages' => [
                        ['role' => 'system', 'content' => 'Summarize notes in 2 to 4 short sentences. Keep the tone neutral, concise, and factual.'],
                        ['role' => 'user', 'content' => $content],
                    ],
                ]);

            if ($response->successful()) {
                $summary = data_get($response->json(), 'choices.0.message.content');

                if (is_string($summary) && trim($summary) !== '') {
                    return trim($summary);
                }
            }
        }

        return $this->fallbackSummary($content);
    }

    public function embedding(string $text): array
    {
        $apiKey = config('ai.openai.api_key');

        if (filled($apiKey)) {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(30)
                ->post(rtrim(config('ai.openai.base_url'), '/') . '/embeddings', [
                    'model' => config('ai.openai.embedding_model'),
                    'input' => $text,
                ]);

            if ($response->successful()) {
                $vector = data_get($response->json(), 'data.0.embedding');

                if (is_array($vector) && $vector !== []) {
                    return array_map('floatval', array_values($vector));
                }
            }
        }

        return $this->fallbackEmbedding($text);
    }

    public function semanticScore(string $query, Note $note): float
    {
        $queryVector = $this->embedding($query);
        $noteVector = $note->embedding ?? $this->embedding($note->title . ' ' . $note->content);

        return $this->vectorSimilarity($queryVector, $noteVector) + $this->keywordBoost($query, $note->title . ' ' . $note->content);
    }

    public function vectorSimilarity(array $left, array $right): float
    {
        if ($left === [] || $right === []) {
            return 0.0;
        }

        if (array_is_list($left) && array_is_list($right)) {
            $length = min(count($left), count($right));
            $dotProduct = 0.0;
            $leftMagnitude = 0.0;
            $rightMagnitude = 0.0;

            for ($index = 0; $index < $length; $index++) {
                $leftValue = (float) $left[$index];
                $rightValue = (float) $right[$index];
                $dotProduct += $leftValue * $rightValue;
                $leftMagnitude += $leftValue ** 2;
                $rightMagnitude += $rightValue ** 2;
            }

            if ($leftMagnitude === 0.0 || $rightMagnitude === 0.0) {
                return 0.0;
            }

            return $dotProduct / (sqrt($leftMagnitude) * sqrt($rightMagnitude));
        }

        $keys = array_values(array_unique(array_merge(array_keys($left), array_keys($right))));
        $dotProduct = 0.0;
        $leftMagnitude = 0.0;
        $rightMagnitude = 0.0;

        foreach ($keys as $key) {
            $leftValue = (float) ($left[$key] ?? 0);
            $rightValue = (float) ($right[$key] ?? 0);
            $dotProduct += $leftValue * $rightValue;
            $leftMagnitude += $leftValue ** 2;
            $rightMagnitude += $rightValue ** 2;
        }

        if ($leftMagnitude === 0.0 || $rightMagnitude === 0.0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($leftMagnitude) * sqrt($rightMagnitude));
    }

    private function keywordBoost(string $query, string $text): float
    {
        $queryTokens = $this->tokens($query);
        $textTokens = $this->tokens($text);

        if ($queryTokens === [] || $textTokens === []) {
            return 0.0;
        }

        $matches = array_intersect($queryTokens, $textTokens);

        return min(0.25, count($matches) / max(count($queryTokens), 1) * 0.25);
    }

    private function fallbackSummary(string $content): string
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', trim($content)) ?: [];
        $summary = trim(implode(' ', array_slice(array_filter($sentences), 0, 3)));

        if ($summary !== '') {
            return mb_strimwidth($summary, 0, 320, '...');
        }

        return mb_strimwidth(trim($content), 0, 320, '...');
    }

    private function fallbackEmbedding(string $text): array
    {
        $counts = [];

        foreach ($this->tokens($text) as $token) {
            $counts[$token] = ($counts[$token] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }

    private function tokens(string $text): array
    {
        $normalized = strtolower(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
        $parts = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $stopWords = ['a', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'for', 'from', 'has', 'have', 'i', 'in', 'is', 'it', 'of', 'on', 'or', 'our', 'the', 'to', 'was', 'were', 'will', 'with', 'you', 'your', 'this', 'that'];

        return array_values(array_filter($parts, static fn (string $token): bool => strlen($token) > 2 && ! in_array($token, $stopWords, true)));
    }
}
