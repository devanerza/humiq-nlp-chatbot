# Humiq — Chatbot Layanan HR & Dashboard Analisis Real-Time

> **Humiq** = *human* + *iq*. Asisten virtual HR berbahasa Indonesia yang menjawab pertanyaan karyawan dan dashboard analisis untuk pengelola HR.

**Status:** Draft v1.0 — tahap perancangan (belum diimplementasikan). Lihat [TASK.md](TASK.md) untuk rencana pengerjaan.

---

## Tentang Humiq

Humiq adalah sistem web dua antarmuka dengan satu mesin NLP di belakangnya:

1. **Chatbot karyawan** (`index.php`) — karyawan menulis pertanyaan HR dengan bahasa bebas, baku maupun santai. Sistem menjawab dengan jawaban resmi yang sudah disiapkan (*retrieval-based*, bukan generatif).
2. **Dashboard HR** (`dashboard.php`) — setiap interaksi direkam ke basis data lalu diringkas menjadi 4 KPI, 2 grafik batang SVG, dan tabel audit log.

Mesin NLP bekerja **tanpa model machine learning dan tanpa LLM**: preprocessing lima tahap, pencocokan Jaccard Similarity terhadap 56 pola, ambang fallback 0,30, dan analisis sentimen berbasis leksikon.

## Fitur utama

- Chat asinkron via Fetch API tanpa reload halaman, dengan tombol pertanyaan cepat.
- Pemahaman kalimat santai, singkatan, dan huruf berulang (contoh: `"kapaaaan"` → `"kapan"`).
- Delapan topik HR: sapaan & panduan, cuti tahunan, cuti melahirkan/khusus, slip gaji & payroll, reimbursement, absensi & lembur, BPJS & benefit, serta kontrak & resign.
- Jalur fallback sopan dengan saran topik HR untuk pertanyaan di luar cakupan.
- Saran topik kedua untuk pertanyaan multimaksud.
- Analisis sentimen leksikon (Positif, Netral, Negatif) dengan dukungan negator dan frasa `belum cair`.
- Lencana confidence dan sentimen pada setiap jawaban.
- Dashboard real-time: total log chat, rata-rata confidence, rasio fallback, total keluhan negatif.
- Grafik distribusi topik dan sentimen berbasis SVG inline.
- Audit log untuk meninjau keluhan dan kalimat fallback sebagai bahan perbaikan korpus.

## Cara kerja singkat

```text
Karyawan
  └─ index.php ── POST JSON { "pesan": "..." } ──► api/chat.php
                                                      │
                                                      ▼
                                              NlpService: case folding,
                                              sanitasi, normalisasi slang & sinonim
                                                │                     │
                                                ▼                     ▼
                                     jalur sentimen           stopword removal
                                     (analyzeSentiment)       + stemming
                                                                    │
                                                                    ▼
                                                     Jaccard vs pola (tb_patterns)
                                                     skor terbaik per intent
                                                                    │
                                      ┌─────────────────────────────┴─────────────┐
                                      ▼                                           ▼
                             skor < 0,30 → fallback                    skor ≥ 0,30 → jawaban resmi
                                      └─────────────────────────────┬─────────────┘
                                                                    ▼
                                                     simpan ke tb_chat_logs
                                                                    ▼
                                                     dashboard.php (KPI, grafik, audit)
```

Parameter keputusan:

| Parameter | Nilai |
|---|---|
| Threshold operasional | `0.30` (rentang kalibrasi `0.25–0.35`) |
| Kondisi fallback | `bestScore < 0.30` → `intent_id = NULL` |
| Saran topik kedua | muncul bila bukan fallback dan skor peringkat 2 `≥ 0.30` |
| Skor Jaccard | `|A ∩ B| / |A ∪ B|`, dibulatkan 4 desimal |
| Sentimen | skor > 0 Positif, < 0 Negatif, = 0 Netral |

## Arsitektur

Sistem dibagi tiga lapis:

| Lapisan | Komponen | Tanggung jawab |
|---|---|---|
| Presentasi | `index.php`, `dashboard.php` | UI obrolan dan dashboard |
| Logika bisnis | `classes/NlpService.php`, `LightweightStemmer.php`, `JaccardEngine.php`, `ChatbotService.php`, `AnalyticsService.php`, `api/chat.php` | Preprocessing, sentimen, inferensi Jaccard, fallback, API, agregasi KPI |
| Data | `config/database.php`, `classes/DatabaseManager.php`, `database.sql` | Koneksi PDO aman, penyimpanan relasional 4 tabel InnoDB |

Aturan arsitektur:

- Antarmuka hanya berkomunikasi dengan `api/chat.php`.
- Seluruh logika NLP berada di kelas PHP.
- Seluruh akses basis data dipusatkan di `DatabaseManager` dengan prepared statements.

## Teknologi

- **Backend:** PHP 8+ (OOP), PDO
- **Basis data:** MySQL InnoDB, utf8mb4
- **Frontend:** HTML, Tailwind CSS, JavaScript murni (Fetch API), SVG inline
- **Server lokal:** Laragon atau XAMPP
- **Tanpa:** LLM, model ML, library grafik, framework frontend

## Struktur direktori

```text
humiq/
├── config/
│   └── database.php           # Koneksi PDO MySQL utf8mb4
├── classes/
│   ├── DatabaseManager.php    # Kueri PDO prepared & simpan log
│   ├── NlpService.php         # Preprocessing topik & sentimen leksikon
│   ├── LightweightStemmer.php # Stemming ringan berbasis kamus kata dasar
│   ├── JaccardEngine.php      # Skor kemiripan himpunan 0,0000–1,0000
│   ├── ChatbotService.php     # Inferensi, threshold, fallback, log
│   └── AnalyticsService.php   # Agregasi KPI & distribusi
├── api/
│   └── chat.php               # Endpoint POST JSON
├── data/
│   ├── stopwords.txt          # Stopword bahasa Indonesia
│   ├── kata-dasar.txt         # Kamus kata dasar
│   └── new_kamusalay.csv      # Kamus normalisasi slang
├── index.php                  # Antarmuka chatbot karyawan
├── dashboard.php              # Dashboard analisis pengelola HR
├── seed_hr.php                # Seeder 8 intent, 56 pola, jawaban resmi
├── database.sql               # DDL 4 tabel
├── PRD.md                     # Product requirements document
├── TASK.md                    # Rencana pengerjaan per fase
└── CHECKLIST.md               # Checklist security, dependency, deployment
```

## Model data

Database `db_chatbot_nlp` berisi empat tabel:

| Tabel | Isi | Relasi |
|---|---|---|
| `tb_intents` | 8 topik HR (`intent_kode`, `nama_topik`) | — |
| `tb_patterns` | 56 contoh pertanyaan + `pola_bersih` hasil preprocessing | FK ke `tb_intents`, `ON DELETE CASCADE` |
| `tb_responses` | Teks jawaban resmi per intent | FK ke `tb_intents`, `ON DELETE CASCADE` |
| `tb_chat_logs` | Riwayat interaksi, skor, sentimen, status fallback | FK ke `tb_intents`, `ON DELETE SET NULL` |

## API

Endpoint tunggal: `api/chat.php` (hanya `POST`).

**Request:**

```json
{ "pesan": "kapan jadwal penggajian bulan ini?" }
```

**Respons sukses (200):**

```json
{
  "jawaban": "…teks jawaban resmi…",
  "topik": "Slip Gaji, Jadwal Gajian & Potongan",
  "confidence": 0.6,
  "sentimen": { "label": "Netral", "skor": 0 },
  "is_fallback": false,
  "saran_topik": null
}
```

**Status:**

| Status | Kondisi | Body |
|---|---|---|
| 200 | Pesan valid (1–500 karakter setelah trim) | JSON respons sukses |
| 400 | Panjang pesan di luar 1–500 karakter | `{ "error": "<pesan ramah>" }` |
| 405 | Metode selain POST | `{ "error": "<pesan ramah>" }` |
| 503 | Basis data/galat tak terduga | `{ "error": "<pesan ramah>" }` |

Pesan yang ditolak 400/405 tidak dicatat ke `tb_chat_logs`.

## Dashboard

- **4 KPI:** total log chat, rata-rata confidence, rasio fallback, total keluhan negatif.
- **2 grafik SVG inline:** distribusi topik (fallback tetap terhitung sebagai `Fallback (Tidak Dikenali)`) dan distribusi sentimen.
- **Audit log:** menampilkan pesan terbaru untuk meninjau keluhan dan kalimat fallback; teks dinamis di-escape.

## Instalasi lokal

> Langkah ini berlaku setelah implementasi selesai (lihat [TASK.md](TASK.md)).

**Prasyarat:** PHP 8+ dengan ekstensi `pdo`, `pdo_mysql`, `mbstring`; MySQL; Laragon atau XAMPP; peramban modern.

1. Letakkan proyek di direktori web Laragon/XAMPP, misalnya `C:\laragon\www\humiq\`.
2. Jalankan MySQL, lalu impor `database.sql` (database `db_chatbot_nlp` dibuat otomatis).
3. Sesuaikan kredensial di `config/database.php`.
4. Jalankan seeder: `php seed_hr.php`.
5. Buka `http://localhost/humiq/index.php` untuk chatbot dan `http://localhost/humiq/dashboard.php` untuk dashboard.

## Pengujian

Rencana pengujian black-box terdiri dari 30 skenario:

| Kelompok | Fokus | Jumlah |
|---|---|---|
| A | Kalimat baku sesuai korpus | 8 |
| B | Santai, singkatan, keluhan, negasi, multimaksud | 9 |
| C | Di luar topik (fallback) | 5 |
| D | Masukan berbahaya & validasi API | 8 |

Rincian skenario dan kriteria lulus ada di [PRD.md](PRD.md) bagian 17. Checklist verifikasi keamanan, dependensi, dan deployment ada di [CHECKLIST.md](CHECKLIST.md).

## Keamanan & batasan

- Seluruh kueri memakai PDO prepared statements (`ATTR_EMULATE_PREPARES = false`).
- Output dinamis di-escape dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` di dashboard dan `textContent` di chatbot.
- API memvalidasi metode dan panjang pesan; galat detail hanya dicatat ke `error_log()`.
- **`dashboard.php` tidak memiliki autentikasi** dan hanya untuk prototipe lokal. Jangan paparkan ke jaringan publik.
- Tidak menangani data gaji/pribadi karyawan lain, persetujuan cuti otomatis, sengketa ketenagakerjaan, atau integrasi HRIS.
- Hanya mendukung Bahasa Indonesia; bukan model generatif/LLM.

## Kontribusi

1. Baca [PRD.md](PRD.md), [TASK.md](TASK.md), dan [CHECKLIST.md](CHECKLIST.md).
2. Ikuti arsitektur tiga lapis; jaga akses DB tetap di `DatabaseManager`.
3. Wajib prepared statement untuk kueri baru dan escaping untuk output dinamis.
4. Tambah pola/ujian baru bila mengubah korpus atau kamus; jangan tambah dependency tanpa justifikasi.
5. Jalankan pemeriksaan mandiri dan skenario black-box terkait sebelum membuat pull request.

## Pengembangan lanjutan

- Bandingkan Jaccard dengan TF-IDF + Cosine Similarity.
- Tambah pola dari audit log dan kalibrasi ulang threshold.
- Tambah autentikasi dashboard dan integrasi HRIS aman.
- Sempurnakan kamus sinonim (`absen`, `kesehatan`).
- Uji dengan data percakapan nyata.

## Dokumentasi

- [PRD.md](PRD.md) — spesifikasi lengkap produk, NLP, data, API, UI, dan pengujian.
- [TASK.md](TASK.md) — fase dan daftar task implementasi.
- [CHECKLIST.md](CHECKLIST.md) — checklist security, dependency, dan deployment.

## Penulis

- **Devan Erza Farandi** — NIM 2410005
- Program Studi Informatika, ITICM
- Mata kuliah Kecerdasan Buatan (TI-103)
- Dosen pengampu: Ardiyan Nur Pratama, S.Kom., M.Kom.

Lisensi belum ditetapkan (proyek akademik).
