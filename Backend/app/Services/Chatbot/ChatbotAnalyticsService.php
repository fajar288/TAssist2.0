<?php

namespace App\Services\Chatbot;

use App\Models\ChatbotPesan;

class ChatbotAnalyticsService
{
    public function __construct(
        protected StemmerService $stemmer
    ) {}

    /**
     * Extract top stemmed topics over the given day window.
     *
     * @return array{total_pertanyaan: int, topics: array<string, int>}
     */
    public function getTopTopics(int $days = 60, int $limit = 20): array
    {
        $messages = ChatbotPesan::query()
            ->where('role', 'user')
            ->where('created_at', '>=', now()->subDays($days))
            ->pluck('pesan');

        $topicCounts = [];

        foreach ($messages as $msg) {
            $tokens = $this->stemmer->tokenizeAndStem($msg);
            foreach ($tokens as $token) {
                if (mb_strlen($token) < 3) {
                    continue;
                }
                $topicCounts[$token] = ($topicCounts[$token] ?? 0) + 1;
            }
        }

        arsort($topicCounts);

        return [
            'total_pertanyaan' => $messages->count(),
            'topics'           => array_slice($topicCounts, 0, $limit, true),
        ];
    }

    /**
     * Fetch and group unanswered chatbot questions without N+1 queries (T-103).
     *
     * @return array<int, array{pertanyaan: string, jumlah: int, terakhir_ditanyakan: string, percakapan_id: int}>
     */
    public function getGroupedUnansweredQuestions(int $days = 60, int $maxAssistantRows = 200): array
    {
        $assistantMessages = ChatbotPesan::query()
            ->where('role', 'assistant')
            ->where('is_refused', false)
            ->where('created_at', '>=', now()->subDays($days))
            ->where(function ($q) {
                $q->whereNull('sumber')
                  ->orWhere('sumber', '[]')
                  ->orWhere('pesan', 'like', '%tidak memiliki informasi%');
            })
            ->orderByDesc('id')
            ->limit($maxAssistantRows)
            ->get(['id', 'percakapan_id', 'created_at']);

        if ($assistantMessages->isEmpty()) {
            return [];
        }

        $convIds = $assistantMessages->pluck('percakapan_id')->unique()->values();

        // Single batched query for all preceding user messages across matched conversations
        $userMessagesByConv = ChatbotPesan::query()
            ->whereIn('percakapan_id', $convIds)
            ->where('role', 'user')
            ->orderByDesc('id')
            ->get(['id', 'percakapan_id', 'pesan'])
            ->groupBy('percakapan_id');

        $grouped = [];

        foreach ($assistantMessages as $assistant) {
            $convUsers = $userMessagesByConv->get($assistant->percakapan_id);
            if (! $convUsers) {
                continue;
            }

            $userMsg = $convUsers->first(fn ($u) => $u->id < $assistant->id);
            if (! $userMsg) {
                continue;
            }

            $key = mb_strtolower(trim($userMsg->pesan), 'UTF-8');
            $waktuIso = $assistant->created_at?->toIso8601String() ?? now()->toIso8601String();

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'pertanyaan'          => $userMsg->pesan,
                    'jumlah'              => 0,
                    'terakhir_ditanyakan' => $waktuIso,
                    'percakapan_id'       => $assistant->percakapan_id,
                ];
            }

            $grouped[$key]['jumlah']++;
            if ($waktuIso > $grouped[$key]['terakhir_ditanyakan']) {
                $grouped[$key]['terakhir_ditanyakan'] = $waktuIso;
                $grouped[$key]['percakapan_id'] = $assistant->percakapan_id;
            }
        }

        $result = array_values($grouped);
        usort($result, fn (array $a, array $b) => [$b['jumlah'], $b['terakhir_ditanyakan']] <=> [$a['jumlah'], $a['terakhir_ditanyakan']]);

        return $result;
    }
}
