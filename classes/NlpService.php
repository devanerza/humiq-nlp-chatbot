<?php

require_once __DIR__ . '/LightweightStemmer.php';

final class NlpService
{
    public const SYNONYM_GROUPS = [
        ['gaji', 'upah', 'salary', 'gajian'],
        ['cuti', 'izin', 'libur', 'off', 'absen'],
        ['reimburse', 'klaim', 'ganti'],
        ['lembur', 'overtime', 'ot'],
        ['bpjs', 'asuransi', 'kesehatan', 'ketenagakerjaan'],
        ['resign', 'keluar', 'berhenti'],
        ['wfh', 'remote', 'hybrid'],
        ['kontrak', 'pkwt'],
        ['slip', 'payslip'],
        ['struk', 'nota', 'kwitansi', 'bukti'],
        ['telat', 'terlambat', 'kesiangan'],
        ['kecewa', 'kesal', 'jengkel'],
    ];

    private const NEGATIVE = ['telat' => true, 'potong' => true, 'ribet' => true, 'error' => true, 'lama' => true, 'susah' => true, 'bingung' => true, 'kecewa' => true, 'gagal' => true];
    private const POSITIVE = ['cepat' => true, 'jelas' => true, 'membantu' => true, 'mudah' => true, 'lancar' => true, 'ramah' => true, 'mantap' => true, 'bagus' => true];
    private const NEGATORS = ['tidak' => true, 'kurang' => true, 'bukan' => true];
    private const ENCLITICS = ['nya', 'lah', 'kah', 'pun', 'ku', 'mu'];

    /** @var array<string, true> */
    private array $stopwords = [];
    /** @var array<string, string> */
    private array $slang = [];
    /** @var array<string, string> */
    private array $synonyms = [];
    private LightweightStemmer $stemmer;

    public function __construct(?string $dataDir = null)
    {
        $dir = $dataDir ?? __DIR__ . '/../data';
        $this->loadStopwords($dir . '/stopwords.txt');
        $this->loadSlang($dir . '/new_kamusalay.csv');
        foreach (self::SYNONYM_GROUPS as $group) {
            $canonical = $group[0];
            foreach ($group as $word) {
                $this->synonyms[$word] = $canonical;
            }
        }
        $this->stemmer = new LightweightStemmer($dir . '/kata-dasar.txt');
    }

    public function preprocess(string $text): string
    {
        $result = [];
        foreach ($this->normalizeWords($text) as $token) {
            if (isset($this->stopwords[$token])) {
                continue;
            }
            $stemmed = $this->stemmer->stem($token);
            if ($stemmed !== '' && !isset($this->stopwords[$stemmed])) {
                $result[$stemmed] = true;
            }
        }
        return implode(' ', array_keys($result));
    }

    /** @return string[] */
    public function normalizeWords(string $text): array
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^a-z0-9\s]+/u', ' ', $text) ?? '';
        $text = preg_replace('/([a-z])\1{2,}/u', '$1', $text) ?? '';
        $parts = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];
        foreach ($parts as $token) {
            $tokens[] = $this->canonical($token);
        }
        return $tokens;
    }

    /** @return array{label: string, skor: int} */
    public function analyzeSentiment(string $text): array
    {
        $tokens = $this->normalizeWords($text);
        $score = 0;
        $negWindow = 0;
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            if ($tokens[$i] === 'belum' && ($tokens[$i + 1] ?? '') === 'cair') {
                $score -= 1;
                $i++;
                $negWindow = 0;
                continue;
            }
            if (isset(self::NEGATORS[$tokens[$i]])) {
                $negWindow = 2;
                continue;
            }
            // "berapa lama" menanyakan durasi, bukan keluhan.
            if ($tokens[$i] === 'lama' && $i > 0 && $tokens[$i - 1] === 'berapa') {
                $negWindow = max(0, $negWindow - 1);
                continue;
            }
            $weight = isset(self::NEGATIVE[$tokens[$i]]) ? -1 : (isset(self::POSITIVE[$tokens[$i]]) ? 1 : 0);
            if ($weight !== 0) {
                if ($negWindow > 0) {
                    $weight *= -1;
                    $negWindow = 0;
                }
                $score += $weight;
            } elseif ($negWindow > 0) {
                $negWindow--;
            }
        }

        $label = $score > 0 ? 'Positif' : ($score < 0 ? 'Negatif' : 'Netral');
        return ['label' => $label, 'skor' => $score];
    }

    private function loadStopwords(string $path): void
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException('Berkas stopword tidak dapat dibaca.');
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $this->stopwords[mb_strtolower($line, 'UTF-8')] = true;
        }
    }

    private function loadSlang(string $path): void
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Kamus slang tidak dapat dibaca.');
        }
        try {
            while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $slang = trim((string)($row[0] ?? ''));
                if ($slang === '' || str_starts_with($slang, '#') || strtolower($slang) === 'slang') {
                    continue;
                }
                $baku = trim((string)($row[1] ?? ''));
                if ($baku !== '') {
                    $this->slang[mb_strtolower($slang, 'UTF-8')] = mb_strtolower($baku, 'UTF-8');
                }
            }
        } finally {
            fclose($handle);
        }
    }

    private function canonical(string $token): string
    {
        $mapped = $this->mapToken($token);
        if ($mapped !== null) {
            return $mapped;
        }
        foreach (self::ENCLITICS as $suffix) {
            if (str_ends_with($token, $suffix) && strlen($token) > strlen($suffix) + 2) {
                $base = substr($token, 0, -strlen($suffix));
                $mapped = $this->mapToken($base);
                if ($mapped !== null) {
                    return $mapped;
                }
            }
        }
        return $token;
    }

    private function mapToken(string $token): ?string
    {
        $current = $token;
        $found = isset($this->slang[$token]) || isset($this->synonyms[$token]);
        for ($i = 0; $i < 3; $i++) {
            $next = $this->slang[$current] ?? $this->synonyms[$current] ?? null;
            if ($next === null || $next === $current) {
                break;
            }
            $current = $next;
            $found = true;
        }
        return $found ? $current : null;
    }
}
