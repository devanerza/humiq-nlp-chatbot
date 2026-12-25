<?php

final class DatabaseManager
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
            return;
        }
        $config = require __DIR__ . '/../config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );
        $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /** @param array<int|string, mixed> $params */
    private function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** @return array<int, array<string, mixed>> */
    public function getPatterns(): array
    {
        $stmt = $this->run(
            'SELECT p.intent_id, p.pola_bersih, i.intent_kode, i.nama_topik
             FROM tb_patterns p
             INNER JOIN tb_intents i ON i.id = p.intent_id
             ORDER BY p.intent_id ASC, p.id ASC'
        );
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function getResponse(int $intentId): ?array
    {
        $stmt = $this->run(
            'SELECT id, intent_id, teks_jawaban
             FROM tb_responses
             WHERE intent_id = :intent_id
             ORDER BY id ASC
             LIMIT 1',
            [':intent_id' => $intentId]
        );
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<string, mixed> $log */
    public function saveLog(array $log): void
    {
        $this->run(
            'INSERT INTO tb_chat_logs
                (intent_id, pesan_user, tokens_bersih, confidence_score, sentiment_label, sentiment_score, is_fallback)
             VALUES
                (:intent_id, :pesan_user, :tokens_bersih, :confidence_score, :sentiment_label, :sentiment_score, :is_fallback)',
            [
                ':intent_id' => $log['intent_id'] ?? null,
                ':pesan_user' => $log['pesan_user'],
                ':tokens_bersih' => $log['tokens_bersih'],
                ':confidence_score' => $log['confidence_score'],
                ':sentiment_label' => $log['sentiment_label'],
                ':sentiment_score' => $log['sentiment_score'],
                ':is_fallback' => $log['is_fallback'],
            ]
        );
    }

    /**
     * Upsert intent lalu ganti pola dan respons per intent dalam satu transaksi.
     * @param array<int, array<string, mixed>> $intents
     * @return array{intents: int, patterns: int, responses: int}
     */
    public function seedCorpus(array $intents): array
    {
        $this->pdo->beginTransaction();
        try {
            $upsert = $this->pdo->prepare(
                'INSERT INTO tb_intents (intent_kode, nama_topik)
                 VALUES (:kode, :topik)
                 ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), nama_topik = VALUES(nama_topik)'
            );
            $deletePatterns = $this->pdo->prepare('DELETE FROM tb_patterns WHERE intent_id = :intent_id');
            $deleteResponses = $this->pdo->prepare('DELETE FROM tb_responses WHERE intent_id = :intent_id');
            $insertPattern = $this->pdo->prepare(
                'INSERT INTO tb_patterns (intent_id, pola_mentah, pola_bersih) VALUES (:intent_id, :mentah, :bersih)'
            );
            $insertResponse = $this->pdo->prepare(
                'INSERT INTO tb_responses (intent_id, teks_jawaban) VALUES (:intent_id, :teks)'
            );

            $patternCount = 0;
            $responseCount = 0;
            foreach ($intents as $intent) {
                $upsert->execute([':kode' => $intent['kode'], ':topik' => $intent['topik']]);
                $intentId = (int)$this->pdo->lastInsertId();
                $deletePatterns->execute([':intent_id' => $intentId]);
                $deleteResponses->execute([':intent_id' => $intentId]);

                foreach ($intent['patterns'] as $pattern) {
                    $insertPattern->execute([
                        ':intent_id' => $intentId,
                        ':mentah' => $pattern['mentah'],
                        ':bersih' => $pattern['bersih'],
                    ]);
                    $patternCount++;
                }
                foreach ($intent['responses'] as $response) {
                    $insertResponse->execute([':intent_id' => $intentId, ':teks' => $response]);
                    $responseCount++;
                }
            }

            $this->pdo->commit();
            return ['intents' => count($intents), 'patterns' => $patternCount, 'responses' => $responseCount];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<string, mixed> */
    public function getKpi(): array
    {
        $stmt = $this->run(
            "SELECT
                COUNT(*) AS total_log,
                COALESCE(AVG(confidence_score), 0) AS avg_confidence,
                COALESCE(SUM(is_fallback), 0) AS total_fallback,
                COALESCE(SUM(CASE WHEN sentiment_label = 'Negatif' THEN 1 ELSE 0 END), 0) AS total_negatif
             FROM tb_chat_logs"
        );
        return $stmt->fetch() ?: ['total_log' => 0, 'avg_confidence' => 0, 'total_fallback' => 0, 'total_negatif' => 0];
    }

    /** @return array<int, array<string, mixed>> */
    public function getTopicDistribution(): array
    {
        $stmt = $this->run(
            "SELECT COALESCE(i.nama_topik, 'Fallback (Tidak Dikenali)') AS topik,
                    COUNT(*) AS total
             FROM tb_chat_logs l
             LEFT JOIN tb_intents i ON i.id = l.intent_id
             GROUP BY topik
             ORDER BY total DESC, topik ASC"
        );
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function getSentimentDistribution(): array
    {
        $stmt = $this->run(
            'SELECT sentiment_label AS sentimen, COUNT(*) AS total
             FROM tb_chat_logs
             GROUP BY sentiment_label
             ORDER BY total DESC, sentiment_label ASC'
        );
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function getAuditLog(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT l.waktu_chat, l.pesan_user, COALESCE(i.nama_topik, 'Fallback (Tidak Dikenali)') AS topik,
                    l.confidence_score, l.sentiment_label, l.sentiment_score, l.is_fallback
             FROM tb_chat_logs l
             LEFT JOIN tb_intents i ON i.id = l.intent_id
             ORDER BY l.waktu_chat DESC, l.id DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
