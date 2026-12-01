<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotPercakapan;
use App\Models\ChatbotPesan;
use App\Services\Chatbot\ChatbotAnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ChatbotAnalyticsWebController extends Controller
{
    public function __construct(
        protected ChatbotAnalyticsService $analytics
    ) {}

    public function index(Request $request)
    {
        $today = Carbon::today();
        $totalPesanHariIni = ChatbotPesan::whereDate('created_at', $today)->count();
        $systemLimit = (int) config('chatbot.system_daily_limit', 1000);
        $sisaLimit = max(0, $systemLimit - $totalPesanHariIni);
        $totalPercakapan = ChatbotPercakapan::count();
        $totalPesan = ChatbotPesan::count();
        $totalRefused = ChatbotPesan::where('is_refused', true)->count();

        // 1. Top Question Topics (via shared ChatbotAnalyticsService)
        $topTopics = $this->analytics->getTopTopics(days: 60, limit: 15)['topics'];

        // 2. Unanswered Questions Log (batched & grouped, T-103)
        $groupedUnanswered = $this->analytics->getGroupedUnansweredQuestions(days: 60, maxAssistantRows: 200);
        $unansweredList = array_map(fn (array $row) => [
            'pertanyaan'    => $row['pertanyaan'],
            'jumlah'        => $row['jumlah'],
            'waktu'         => $row['terakhir_ditanyakan'],
            'percakapan_id' => $row['percakapan_id'],
        ], array_slice($groupedUnanswered, 0, 50));

        return view('admin.chatbot.analytics', compact(
            'totalPesanHariIni',
            'systemLimit',
            'sisaLimit',
            'totalPercakapan',
            'totalPesan',
            'totalRefused',
            'topTopics',
            'unansweredList'
        ));
    }
}
