<?php

require_once __DIR__ . '/NlpService.php';
require_once __DIR__ . '/JaccardEngine.php';
require_once __DIR__ . '/DatabaseManager.php';

final class ChatbotService
{
    public const THRESHOLD = 0.30;

    public const FALLBACK_JAWABAN = 'Maaf, saya belum mengenali pertanyaan tersebut. Saya dapat membantu topik HR berikut: cuti tahunan, cuti melahirkan & cuti khusus, slip gaji & payroll, reimbursement, absensi & lembur, BPJS & benefit, serta kontrak & resign. Silakan tulis ulang pertanyaan Anda dengan kata kunci topik tersebut.';

    private DatabaseManager $db;
    private NlpService $nlp;
    private JaccardEngine $jaccard;

    public function __construct(?DatabaseManager $db = null, ?NlpService $nlp = null, ?JaccardEngine $jaccard = null)
    {
        $this->db = $db ?? new DatabaseManager();
        $this->nlp = $nlp ?? new NlpService();
        $this->jaccard = $jaccard ?? new JaccardEngine();
    }

    /** @return array<string, mixed> */
    public function reply(string $message): array
    {
        $cleanText = $this->nlp->preprocess($message);
        $tokens = $cleanText === '' ? [] : explode(' ', $cleanText);
        $sentiment = $this->nlp->analyzeSentiment($message);

        $scores = [];
        $topics = [];
        foreach ($this->db->getPatterns() as $pattern) {
            $intentId = (int)$pattern['intent_id'];
            $patternTokens = trim((string)$pattern['pola_bersih']) === ''
                ? []
                : explode(' ', (string)$pattern['pola_bersih']);
            $score = $this->jaccard->score($tokens, $patternTokens);
            if (!isset($scores[$intentId]) || $score > $scores[$intentId]) {
                $scores[$intentId] = $score;
            }
            $topics[$intentId] = (string)$pattern['nama_topik'];
        }

        $ranking = [];
        foreach ($scores as $intentId => $score) {
            $ranking[] = ['id' => $intentId, 'score' => $score];
        }
        usort($ranking, static function (array $a, array $b): int {
            return ($b['score'] <=> $a['score']) ?: ($a['id'] <=> $b['id']);
        });

        $best = $ranking[0] ?? null;
        $bestId = $best !== null ? (int)$best['id'] : null;
        $bestScore = $best !== null ? (float)$best['score'] : 0.0;
        $isFallback = $best === null || $bestScore < self::THRESHOLD;

        $suggestTopic = null;
        if (!$isFallback && isset($ranking[1]) && (float)$ranking[1]['score'] >= self::THRESHOLD) {
            $suggestTopic = $topics[(int)$ranking[1]['id']] ?? null;
        }

        if ($isFallback) {
            $answer = self::FALLBACK_JAWABAN;
            $topic = null;
            $intentId = null;
        } else {
            $response = $this->db->getResponse($bestId);
            if ($response === null) {
                throw new RuntimeException('Respons resmi tidak ditemukan untuk intent id ' . $bestId);
            }
            $answer = (string)$response['teks_jawaban'];
            $topic = $topics[$bestId];
            $intentId = $bestId;
        }

        $this->db->saveLog([
            'intent_id' => $intentId,
            'pesan_user' => $message,
            'tokens_bersih' => $cleanText,
            'confidence_score' => $bestScore,
            'sentiment_label' => $sentiment['label'],
            'sentiment_score' => $sentiment['skor'],
            'is_fallback' => $isFallback ? 1 : 0,
        ]);

        return [
            'jawaban' => $answer,
            'topik' => $topic,
            'confidence' => $bestScore,
            'sentimen' => ['label' => $sentiment['label'], 'skor' => $sentiment['skor']],
            'is_fallback' => $isFallback,
            'saran_topik' => $suggestTopic,
        ];
    }
}
