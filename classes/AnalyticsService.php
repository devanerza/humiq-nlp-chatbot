<?php

require_once __DIR__ . '/DatabaseManager.php';

final class AnalyticsService
{
    private DatabaseManager $db;

    public function __construct(?DatabaseManager $db = null)
    {
        $this->db = $db ?? new DatabaseManager();
    }

    /** @return array<string, int|float> */
    public function getKpi(): array
    {
        $row = $this->db->getKpi();
        $total = (int)($row['total_log'] ?? 0);
        $fallback = (int)($row['total_fallback'] ?? 0);
        return [
            'total_log' => $total,
            'avg_confidence' => (float)($row['avg_confidence'] ?? 0),
            'total_fallback' => $fallback,
            'rasio_fallback' => $total > 0 ? ($fallback / $total) * 100 : 0.0,
            'total_negatif' => (int)($row['total_negatif'] ?? 0),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function getTopicDistribution(): array
    {
        $rows = $this->db->getTopicDistribution();
        foreach ($rows as &$row) {
            $row['total'] = (int)$row['total'];
        }
        return $rows;
    }

    /** @return array<int, array<string, mixed>> */
    public function getSentimentDistribution(): array
    {
        $rows = $this->db->getSentimentDistribution();
        foreach ($rows as &$row) {
            $row['total'] = (int)$row['total'];
        }
        return $rows;
    }

    /** @return array<int, array<string, mixed>> */
    public function getAuditLog(int $limit = 50): array
    {
        return $this->db->getAuditLog($limit);
    }
}
