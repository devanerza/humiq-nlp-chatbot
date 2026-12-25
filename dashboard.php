<?php

ini_set('display_errors', '0');
require_once __DIR__ . '/classes/AnalyticsService.php';

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function renderKpi(array $kpi): string
{
    $cards = [
        ['Total Log Chat', number_format($kpi['total_log'], 0, ',', '.')],
        ['Rata-rata Confidence', number_format($kpi['avg_confidence'], 4, ',', '.')],
        ['Rasio Fallback', number_format($kpi['rasio_fallback'], 2, ',', '.') . '%'],
        ['Total Keluhan Negatif', number_format($kpi['total_negatif'], 0, ',', '.')],
    ];
    $html = '<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">';
    foreach ($cards as [$label, $value]) {
        $html .= '<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">'
            . '<p class="text-sm font-medium text-slate-500">' . h($label) . '</p>'
            . '<p class="mt-2 text-3xl font-bold text-slate-900">' . h($value) . '</p>'
            . '</div>';
    }
    return $html . '</div>';
}

function renderHorizontalBarChart(string $title, array $rows, string $labelKey, string $valueKey, array $colors = []): string
{
    $max = 0;
    foreach ($rows as $row) {
        $max = max($max, (int)$row[$valueKey]);
    }
    $barHeight = 26;
    $gap = 14;
    $labelWidth = 250;
    $chartWidth = 520;
    $height = max(60, count($rows) * ($barHeight + $gap) + 20);

    $html = '<section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">'
        . '<h2 class="mb-4 text-lg font-semibold text-slate-900">' . h($title) . '</h2>';
    if (count($rows) === 0) {
        return $html . '<p class="text-sm text-slate-500">Belum ada data.</p></section>';
    }

    $html .= '<svg viewBox="0 0 ' . ($labelWidth + $chartWidth + 90) . ' ' . $height . '" role="img" aria-label="' . h($title) . '" class="h-auto w-full">';
    $y = 10;
    foreach ($rows as $index => $row) {
        $label = (string)$row[$labelKey];
        $value = (int)$row[$valueKey];
        $width = $max > 0 ? (int)round(($value / $max) * $chartWidth) : 0;
        $color = $colors[$label] ?? '#2563eb';
        $html .= '<text x="0" y="' . ($y + 18) . '" font-size="12" fill="#334155">' . h($label) . '</text>'
            . '<rect x="' . $labelWidth . '" y="' . $y . '" width="' . $chartWidth . '" height="' . $barHeight . '" rx="4" fill="#f1f5f9"></rect>'
            . '<rect x="' . $labelWidth . '" y="' . $y . '" width="' . $width . '" height="' . $barHeight . '" rx="4" fill="' . h($color) . '"></rect>'
            . '<text x="' . ($labelWidth + $chartWidth + 8) . '" y="' . ($y + 18) . '" font-size="12" font-weight="600" fill="#0f172a">' . h((string)$value) . '</text>';
        $y += $barHeight + $gap;
    }
    return $html . '</svg></section>';
}

function renderAuditLog(array $rows): string
{
    $html = '<section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">'
        . '<h2 class="mb-4 text-lg font-semibold text-slate-900">Audit Log Terbaru (50 baris)</h2>'
        . '<div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm">'
        . '<thead><tr class="text-xs uppercase tracking-wide text-slate-500">'
        . '<th class="px-3 py-2">Waktu</th><th class="px-3 py-2">Pesan</th><th class="px-3 py-2">Topik</th>'
        . '<th class="px-3 py-2">Confidence</th><th class="px-3 py-2">Sentimen</th><th class="px-3 py-2">Fallback</th>'
        . '</tr></thead><tbody class="divide-y divide-slate-100">';
    if (count($rows) === 0) {
        $html .= '<tr><td colspan="6" class="px-3 py-4 text-slate-500">Belum ada log percakapan.</td></tr>';
    }
    foreach ($rows as $row) {
        $status = ((int)$row['is_fallback'] === 1) ? 'Fallback' : 'Terjawab';
        $sentiment = (string)$row['sentiment_label'] . ' (' . (string)$row['sentiment_score'] . ')';
        $html .= '<tr>'
            . '<td class="whitespace-nowrap px-3 py-2 text-slate-500">' . h($row['waktu_chat']) . '</td>'
            . '<td class="max-w-md break-words px-3 py-2 text-slate-800">' . h($row['pesan_user']) . '</td>'
            . '<td class="px-3 py-2 text-slate-700">' . h($row['topik']) . '</td>'
            . '<td class="whitespace-nowrap px-3 py-2 text-slate-700">' . h(number_format((float)$row['confidence_score'], 4, ',', '.')) . '</td>'
            . '<td class="whitespace-nowrap px-3 py-2 text-slate-700">' . h($sentiment) . '</td>'
            . '<td class="whitespace-nowrap px-3 py-2 text-slate-700">' . h($status) . '</td>'
            . '</tr>';
    }
    return $html . '</tbody></table></div></section>';
}

$service = new AnalyticsService();
$kpi = $service->getKpi();
$topicRows = $service->getTopicDistribution();
$sentimentRows = $service->getSentimentDistribution();
$auditRows = $service->getAuditLog(50);

$content = renderKpi($kpi)
    . '<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">'
    . renderHorizontalBarChart('Distribusi Topik', $topicRows, 'topik', 'total')
    . renderHorizontalBarChart('Distribusi Sentimen', $sentimentRows, 'sentimen', 'total', ['Positif' => '#16a34a', 'Netral' => '#64748b', 'Negatif' => '#dc2626'])
    . '</div>'
    . '<div class="mt-6">' . renderAuditLog($auditRows) . '</div>';

if (($_GET['partial'] ?? '') === '1') {
    echo $content;
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Humiq — Dashboard HR</title>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <div>
                <h1 class="text-2xl font-bold">Humiq — Dashboard Analisis HR</h1>
                <p class="text-sm text-slate-500">Ringkasan real-time percakapan chatbot HR (penyegaran otomatis tiap 7 detik).</p>
            </div>
            <a href="index.php" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Buka Chatbot</a>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-6">
        <div id="dashboard-content"><?= $content ?></div>
        <p class="mt-6 text-xs text-slate-500">Prototipe lokal tanpa autentikasi — jangan paparkan dashboard ini ke jaringan publik.</p>
    </main>
    <script>
        const panel = document.getElementById('dashboard-content');
        async function refreshDashboard() {
            try {
                const response = await fetch('dashboard.php?partial=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) return;
                panel.innerHTML = await response.text();
            } catch (error) {
                // Pertahankan tampilan terakhir saat jaringan lokal bermasalah.
            }
        }
        setInterval(refreshDashboard, 7000);
    </script>
</body>
</html>
