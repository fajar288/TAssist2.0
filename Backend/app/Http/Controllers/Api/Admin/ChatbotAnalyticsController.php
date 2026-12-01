<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Chatbot\ChatbotAnalyticsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotAnalyticsController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected ChatbotAnalyticsService $analytics
    ) {}

    /**
     * Get most frequently asked question topics (T-36, F-BOT-05).
     * GET /api/v1/admin/chatbot/analytics/top-questions
     */
    public function topQuestions(Request $request): JsonResponse
    {
        $summary = $this->analytics->getTopTopics(days: 60, limit: 20);

        $ranked = [];
        $rank = 1;
        foreach ($summary['topics'] as $topic => $count) {
            $ranked[] = [
                'rank'      => $rank++,
                'topik'     => $topic,
                'frekuensi' => $count,
            ];
        }

        return $this->successResponse('Top pertanyaan chatbot berhasil diambil.', [
            'total_pertanyaan' => $summary['total_pertanyaan'],
            'top_topik'        => $ranked,
        ]);
    }

    /**
     * Get questions the chatbot could not answer (T-36, F-BOT-05, T-103).
     * GET /api/v1/admin/chatbot/analytics/unanswered
     */
    public function unanswered(Request $request): JsonResponse
    {
        $grouped = $this->analytics->getGroupedUnansweredQuestions(days: 60, maxAssistantRows: 200);

        $payload = array_map(fn (array $row) => [
            'pertanyaan'          => $row['pertanyaan'],
            'jumlah'              => $row['jumlah'],
            'terakhir_ditanyakan' => $row['terakhir_ditanyakan'],
        ], $grouped);

        return $this->successResponse('Log pertanyaan belum terjawab berhasil diambil.', $payload);
    }
}
