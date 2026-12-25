<?php

require_once __DIR__ . '/classes/NlpService.php';
require_once __DIR__ . '/classes/JaccardEngine.php';
require_once __DIR__ . '/classes/ChatbotService.php';

function checkSame(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$label}\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "OK: {$label}\n";
}

function checkTrue(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    echo "OK: {$label}\n";
}

$jaccard = new JaccardEngine();
$stemmer = new LightweightStemmer();
$nlp = new NlpService();

checkSame(0.6, $jaccard->score(['cek', 'jadwal', 'gaji', 'kapan', 'cair'], ['kapan', 'gaji', 'cair']), 'Jaccard 0.6000');
checkSame(0.1429, $jaccard->score(['cek', 'jadwal', 'gaji', 'kapan', 'cair'], ['tanggal', 'gaji', 'berapa']), 'Jaccard 0.1429');
checkSame(0.0, $jaccard->score([], []), 'Jaccard himpunan kosong');
checkSame(0.5, $jaccard->score(['a', 'a', 'b'], ['b']), 'Jaccard himpunan unik');

checkSame('bayar', $stemmer->stem('dibayarkan'), 'Stem dibayarkan -> bayar');
checkSame('potong', $stemmer->stem('potongan'), 'Stem potongan -> potong');

checkSame(
    'cek jadwal gaji kapan cair',
    $nlp->preprocess('Min, TLG cek jadwal GAJIAN dong, kapaaaan cair?'),
    'Preprocessing B1'
);
checkSame(12, count(NlpService::SYNONYM_GROUPS), 'Kamus sinonim 12 kelompok');

checkSame(['label' => 'Negatif', 'skor' => -1], $nlp->analyzeSentiment('prosedur tidak jelas'), 'Sentimen tidak jelas');
checkSame(['label' => 'Positif', 'skor' => 1], $nlp->analyzeSentiment('tidak lama'), 'Sentimen tidak lama');
checkSame(['label' => 'Negatif', 'skor' => -2], $nlp->analyzeSentiment('slip gaji telat mulu, ribet banget!'), 'Sentimen B2');
checkSame(['label' => 'Negatif', 'skor' => -2], $nlp->analyzeSentiment('aplikasi absen error terus, ribet banget'), 'Sentimen B3');
checkSame(['label' => 'Negatif', 'skor' => -1], $nlp->analyzeSentiment('pengen resign tapi alurnya ribet banget'), 'Sentimen B4');
checkSame(['label' => 'Negatif', 'skor' => -1], $nlp->analyzeSentiment('prosedur klaim reimburse tidak jelas'), 'Sentimen B5');
checkSame(['label' => 'Positif', 'skor' => 3], $nlp->analyzeSentiment('proses pengajuan cuti tidak lama, mudah dan jelas'), 'Sentimen B6');
checkSame(['label' => 'Netral', 'skor' => 0], $nlp->analyzeSentiment('Berapa lama durasi cuti melahirkan?'), 'Sentimen A2 berapa lama');
checkSame(['label' => 'Negatif', 'skor' => -1], $nlp->analyzeSentiment('gaji belum cair'), 'Sentimen bigram belum cair');
checkSame(['label' => 'Netral', 'skor' => 0], $nlp->analyzeSentiment('cek jadwal gaji kapan cair'), 'Sentimen netral');

checkSame(0.30, ChatbotService::THRESHOLD, 'Threshold 0.30');

// Uji batas threshold memakai SQLite in-memory agar tidak bergantung MySQL.
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE tb_intents (id INTEGER PRIMARY KEY, intent_kode TEXT, nama_topik TEXT)');
$pdo->exec('CREATE TABLE tb_patterns (id INTEGER PRIMARY KEY, intent_id INTEGER, pola_mentah TEXT, pola_bersih TEXT)');
$pdo->exec('CREATE TABLE tb_responses (id INTEGER PRIMARY KEY, intent_id INTEGER, teks_jawaban TEXT)');
$pdo->exec('CREATE TABLE tb_chat_logs (id INTEGER PRIMARY KEY, intent_id INTEGER NULL, pesan_user TEXT, tokens_bersih TEXT, confidence_score REAL, sentiment_label TEXT, sentiment_score REAL, is_fallback INTEGER)');
$pdo->exec("INSERT INTO tb_intents VALUES (1, 'batas', 'Batas'), (2, 'di_bawah', 'Di Bawah')");
$pdo->exec("INSERT INTO tb_patterns VALUES (1, 1, 'a b c d e f g h i j', 'a b c d e f g h i j')");
$pdo->exec("INSERT INTO tb_patterns VALUES (2, 2, 'a b c d e f g h i j k', 'a b c d e f g h i j k')");
$pdo->exec("INSERT INTO tb_responses VALUES (1, 1, 'jawaban batas'), (2, 2, 'jawaban di bawah')");

$chatbot = new ChatbotService(new DatabaseManager($pdo), $nlp, $jaccard);
$atThreshold = $chatbot->reply('a b c');
checkSame(0.3, $atThreshold['confidence'], 'Confidence tepat 0.30');
checkSame(false, $atThreshold['is_fallback'], 'Skor 0.30 bukan fallback');
checkSame('Batas', $atThreshold['topik'], 'Topik skor 0.30');

$belowThreshold = $chatbot->reply('x y z');
checkTrue($belowThreshold['is_fallback'], 'Skor < 0.30 fallback');
checkSame(null, $belowThreshold['topik'], 'Topik fallback null');

$rows = $pdo->query('SELECT intent_id, is_fallback FROM tb_chat_logs ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
checkSame(2, count($rows), 'Dua log tersimpan');
checkSame(1, (int)$rows[0]['intent_id'], 'Log non-fallback menyimpan intent_id');
checkSame(null, $rows[1]['intent_id'], 'Log fallback menyimpan intent_id NULL');

echo "Semua pemeriksaan lulus.\n";
