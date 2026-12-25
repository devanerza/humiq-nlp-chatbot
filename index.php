<?php
ini_set('display_errors', '0');
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$quickQuestions = [
    'Bagaimana prosedur pengajuan cuti tahunan?',
    'Berapa lama durasi cuti melahirkan?',
    'Bagaimana cara mengunduh slip gaji?',
    'Bagaimana prosedur klaim reimbursement biaya transport?',
    'Apa aturan keterlambatan masuk kerja?',
    'Bagaimana cara mengaktifkan BPJS Kesehatan?',
    'Bagaimana prosedur pengunduran diri atau resign?',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Humiq — Chatbot Layanan HR</title>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <div>
                <h1 class="text-2xl font-bold">Humiq</h1>
                <p class="text-sm text-slate-500">Asisten virtual layanan HR helpdesk</p>
            </div>
            <a href="dashboard.php" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Dashboard HR</a>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-6">
        <section class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="mb-2 text-sm font-medium text-slate-600">Pertanyaan cepat</p>
            <div class="flex flex-wrap gap-2" id="quick-questions">
                <?php foreach ($quickQuestions as $question): ?>
                    <button type="button" class="quick-btn rounded-full border border-slate-300 bg-slate-50 px-3 py-1.5 text-left text-sm text-slate-700 hover:bg-slate-200" data-question="<?= h($question) ?>"><?= h($question) ?></button>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="chat-box" class="flex min-h-[320px] flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm" aria-live="polite"></section>

        <form id="chat-form" class="mt-4 flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <label for="message-input" class="text-sm font-medium text-slate-600">Tulis pertanyaan HR (maks. 500 karakter)</label>
            <div class="flex flex-wrap gap-2">
                <input id="message-input" name="pesan" type="text" maxlength="500" autocomplete="off" placeholder="Contoh: kapan jadwal gajian bulan ini?" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none" required>
                <button id="send-button" type="submit" class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50">Kirim</button>
            </div>
            <p class="text-right text-xs text-slate-500"><span id="char-count">0</span>/500</p>
        </form>
    </main>

    <script>
        const chatBox = document.getElementById('chat-box');
        const form = document.getElementById('chat-form');
        const input = document.getElementById('message-input');
        const sendButton = document.getElementById('send-button');
        const charCount = document.getElementById('char-count');

        function addBubble(text, role, payload) {
            const row = document.createElement('div');
            row.className = role === 'user' ? 'flex justify-end' : 'flex justify-start';

            const bubble = document.createElement('div');
            bubble.className = role === 'user'
                ? 'max-w-[85%] rounded-2xl rounded-br-sm bg-slate-900 px-4 py-2.5 text-sm text-white'
                : 'max-w-[85%] rounded-2xl rounded-bl-sm bg-slate-100 px-4 py-2.5 text-sm text-slate-800';

            const body = document.createElement('p');
            body.className = 'whitespace-pre-wrap break-words';
            body.textContent = text;
            bubble.appendChild(body);

            if (payload) {
                const badges = document.createElement('div');
                badges.className = 'mt-2 flex flex-wrap gap-1.5 text-xs';

                const confidence = document.createElement('span');
                confidence.className = 'rounded-full bg-blue-100 px-2 py-0.5 font-medium text-blue-800';
                confidence.textContent = 'Confidence ' + Number(payload.confidence).toFixed(4);
                badges.appendChild(confidence);

                const sentiment = document.createElement('span');
                sentiment.className = 'rounded-full bg-amber-100 px-2 py-0.5 font-medium text-amber-800';
                sentiment.textContent = 'Sentimen ' + payload.sentimen.label + ' (' + payload.sentimen.skor + ')';
                badges.appendChild(sentiment);

                if (payload.is_fallback) {
                    const fallback = document.createElement('span');
                    fallback.className = 'rounded-full bg-rose-100 px-2 py-0.5 font-medium text-rose-800';
                    fallback.textContent = 'Fallback';
                    badges.appendChild(fallback);
                }

                bubble.appendChild(badges);

                if (payload.saran_topik) {
                    const suggestion = document.createElement('p');
                    suggestion.className = 'mt-2 rounded-lg bg-white px-2.5 py-1.5 text-xs text-slate-600';
                    suggestion.textContent = 'Mungkin Anda juga ingin bertanya tentang: ' + payload.saran_topik;
                    bubble.appendChild(suggestion);
                }
            }

            row.appendChild(bubble);
            chatBox.appendChild(row);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        async function sendMessage(text) {
            const message = text.trim();
            if (message === '') return;

            addBubble(message, 'user', null);
            input.value = '';
            charCount.textContent = '0';
            sendButton.disabled = true;

            try {
                const response = await fetch('api/chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ pesan: message })
                });
                let data = null;
                try {
                    data = await response.json();
                } catch (parseError) {
                    data = null;
                }

                if (!response.ok) {
                    addBubble((data && data.error) ? data.error : 'Maaf, layanan sedang bermasalah. Coba lagi nanti.', 'bot', null);
                    return;
                }
                if (!data) {
                    addBubble('Maaf, respons layanan tidak dapat dibaca.', 'bot', null);
                    return;
                }
                addBubble(data.jawaban, 'bot', data);
            } catch (error) {
                addBubble('Maaf, tidak dapat terhubung ke layanan. Periksa koneksi lokal Anda.', 'bot', null);
            } finally {
                sendButton.disabled = false;
                input.focus();
            }
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            sendMessage(input.value);
        });

        input.addEventListener('input', function () {
            charCount.textContent = String(input.value.length);
        });

        document.querySelectorAll('.quick-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                sendMessage(button.dataset.question || button.textContent);
            });
        });

        addBubble('Halo! Saya Humiq, asisten virtual HR. Silakan pilih pertanyaan cepat atau tulis pertanyaan HR Anda.', 'bot', null);
    </script>
</body>
</html>
