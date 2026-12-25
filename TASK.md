# TASK — Humiq

Rencana pengerjaan proyek per fase, diturunkan dari [PRD.md](PRD.md).

- **Produk:** Humiq (human + iq) — Chatbot Layanan HR Berbasis NLP dengan Dashboard Analisis Real-Time
- **Status awal:** Draft v1.0, tahap perancangan (belum diimplementasikan)
- **Cara pakai:** centang `[x]` setelah task selesai dan kriteria selesai terpenuhi.

## Peta fase

| Fase | Fokus | Rujukan PRD |
|---|---|---|
| P0 | Persiapan & keputusan terbuka | Bagian 15, 19 |
| P1 | Data & basis data | Bagian 10, 11, 16 (Tahap 1) |
| P2 | Mesin NLP & backend API | Bagian 8, 9, 12, 14, 16 (Tahap 2) |
| P3 | Antarmuka obrolan & dashboard | Bagian 13, 16 (Tahap 3) |
| P4 | Pengujian, dokumentasi & rilis | Bagian 17, 22, 16 (Tahap 4) |
| P5 | Pengembangan lanjutan (opsional, di luar cakupan) | Bagian 21 |

**Urutan kritis:** P0 → P1.1–P1.5 → P2.1–P2.4 → P1.6 (butuh `NlpService::preprocess()`) → P2.5–P2.6 → P3 → P4.

---

## Fase 0 — Persiapan & keputusan terbuka

- [x] **P0.1 Putuskan butir [Usulan] yang memblokir implementasi.**
  - Minimal: U-03 (teks jawaban resmi), U-04 (sumber stopword, kata dasar, kamus slang), U-05 (skema JSON respons), U-06 (kolom & jumlah baris audit log), U-07 (mekanisme real-time), U-08 (tie-break intent), U-09 (pilihan jawaban), U-13 (frasa `belum cair`).
  - Catat keputusan di PRD atau dokumen tim.
  - **Selesai bila:** tidak ada butir [Usulan] yang menghambat coding tanpa keputusan.

- [x] **P0.2 Siapkan lingkungan lokal.**
  - Laragon atau XAMPP, PHP 8+, MySQL, ekstensi `pdo`, `pdo_mysql`, `mbstring`.
  - **Selesai bila:** `php -v` dan `php -m` menunjukkan kebutuhan di atas.

- [x] **P0.3 Buat struktur direktori sesuai PRD 8.3.**
  - `config/`, `classes/`, `api/`, `data/`, plus halaman root.
  - **Selesai bila:** struktur folder tersedia.

- [x] **P0.4 Inisialisasi Git dan `.gitignore`.**
  - Abaikan kredensial lokal/override, log, dan berkas editor.
  - **Selesai bila:** `git status` bersih dari berkas rahasia.

---

## Fase 1 — Data & basis data

- [x] **P1.1 Tulis `database.sql`.**
  - DDL 4 tabel: `tb_intents`, `tb_patterns`, `tb_responses`, `tb_chat_logs`.
  - InnoDB, utf8mb4, foreign key sesuai PRD 11.3, indeks `waktu_chat`, `sentiment_label`, `is_fallback`.
  - **Selesai bila:** impor ke MySQL berhasil tanpa galat dan keempat tabel terbentuk.

- [x] **P1.2 Siapkan `data/stopwords.txt`.**
  - Sertakan kata fungsi/partikel yang muncul di contoh, misalnya `admin`, `tolong`, `dong`, `min`, `kak`.
  - Catat sumber daftar.
  - **Selesai bila:** contoh PRD 9.1 tahap 4 menghasilkan `cek jadwal gaji kapan cair`.

- [x] **P1.3 Siapkan `data/kata-dasar.txt`.**
  - Kamus kata dasar untuk verifikasi stemming; sertakan `bayar`, `potong`, dan kata dasar domain HR lain.
  - Catat sumber daftar.
  - **Selesai bila:** `dibayarkan` → `bayar`, `potongan` → `potong`.

- [x] **P1.4 Siapkan `data/new_kamusalay.csv`.**
  - Normalisasi singkatan/slang pada korpus dan skenario uji: `min`, `tlg`, `gmn`, `bgt`, `gw`, `blm`, `dll`.
  - Catat sumber data.
  - **Selesai bila:** pemetaan slang utama tersedia dan terbaca oleh `NlpService`.

- [x] **P1.5 Tulis data domain HR di `seed_hr.php`.**
  - 8 intent dengan `intent_kode` dan `nama_topik` sesuai PRD 10.1.
  - 56 pola sesuai PRD 10.3.
  - Minimal 8 jawaban resmi (1 per intent) + balasan fallback generik berisi saran topik HR (U-03).
  - Tandai teks jawaban sebagai kebijakan contoh.
  - **Selesai bila:** data lengkap dan sesuai daftar PRD.

- [x] **P1.6 Implementasikan `seed_hr.php`.**
  - Isi intent, pola dengan `pola_bersih = NlpService::preprocess(pola_mentah)`, dan respons.
  - Aman dijalankan ulang tanpa duplikasi.
  - **Tergantung:** P2.1–P2.3.
  - **Selesai bila:** `SELECT COUNT(*)` = 8 intent, 56 pola, ≥ 8 respons; tidak ada `pola_bersih` kosong; contoh B1 sesuai.

---

## Fase 2 — Mesin NLP & backend API

- [x] **P2.1 Implementasikan `classes/JaccardEngine.php`.**
  - `score(array $a, array $b): float` sesuai Kode 4.1.
  - Himpunan unik, gabungan kosong → `0.0`, pembulatan 4 desimal.
  - **Selesai bila:** `{cek,jadwal,gaji,kapan,cair}` vs `kapan gaji cair` = `0.6000`; vs `tanggal gajian berapa` = `0.1429`.

- [x] **P2.2 Implementasikan `classes/LightweightStemmer.php`.**
  - Muat `kata-dasar.txt` sebagai hash set.
  - Hapus imbuhan lalu verifikasi hasil terhadap kamus.
  - **Selesai bila:** contoh `dibayarkan` → `bayar`, `potongan` → `potong` lulus.

- [x] **P2.3 Implementasikan `classes/NlpService.php`.**
  - `preprocess()`: 5 tahap (case folding, sanitasi + pangkas huruf berulang ≥3, normalisasi slang & sinonim, stopword removal, stemming).
  - `normalizeWords()`: hasil normalisasi tanpa stopword removal.
  - Kamus sinonim 12 kelompok sesuai PRD 9.4.
  - `analyzeSentiment()`: leksikon negatif/positif, negator jendela 2 token, bigram `belum cair`; diproses dari hasil `normalizeWords()` sebelum stopword removal.
  - **Selesai bila:** B1 menghasilkan `cek jadwal gaji kapan cair`; contoh sentimen PRD 9.5 benar (`-2`, `-1`, `+1`); B2–B6 sesuai.

- [x] **P2.4 Implementasikan `config/database.php` dan `classes/DatabaseManager.php`.**
  - PDO MySQL utf8mb4, `ERRMODE_EXCEPTION`, `ATTR_EMULATE_PREPARES = false`.
  - Metode `getPatterns()`, `getResponse()`, `saveLog()`; tambahkan metode kueri analytics yang diperlukan.
  - Seluruh kueri memakai prepared statement; tidak ada input pengguna digabung ke teks SQL.
  - **Selesai bila:** semua akses DB terpusat di `DatabaseManager`; koneksi berhasil.

- [x] **P2.5 Implementasikan `classes/ChatbotService.php`.**
  - Ambil pola, hitung Jaccard per pola, simpan skor terbaik per intent.
  - Urutkan menurun; tie-break intent `id` terkecil (U-08).
  - `THRESHOLD = 0.30`; fallback bila skor tertinggi `< 0.30` → `intent_id = NULL`, balasan sopan + saran topik HR.
  - Saran topik peringkat 2 hanya bila bukan fallback dan skor ≥ `0.30`.
  - Simpan log tiap pesan valid; balasan fallback generik tidak butuh baris `tb_responses`.
  - **Selesai bila:** respons 200 memuat `jawaban`, `topik`, `confidence`, `sentimen {label, skor}`, `is_fallback`, `saran_topik`; B9, C1, C2, C5 sesuai.

- [x] **P2.6 Implementasikan `api/chat.php`.**
  - Hanya POST (405), validasi `trim` + `mb_strlen(..., 'UTF-8')` 1–500 karakter (400), sukses 200.
  - `try-catch (Throwable)` → `error_log()`, respons 503 JSON ramah tanpa detail teknis.
  - Pesan yang ditolak 400/405 tidak tercatat ke log.
  - **Selesai bila:** skenario D3–D8 lulus sesuai PRD 12.

- [x] **P2.7 Buat pemeriksaan mandiri berbasis assert.**
  - Cek Jaccard (termasuk himpunan kosong), preprocessing B1, sentimen `tidak jelas` dan `tidak lama`, batas threshold.
  - Tanpa framework tambahan.
  - **Selesai bila:** skrip lulus dijalankan dari CLI.

---

## Fase 3 — Antarmuka obrolan & dashboard

- [x] **P3.1 Implementasikan `index.php`.**
  - Gelembung obrolan via `textContent`, tombol pertanyaan cepat HR, input maks 500 karakter, kirim via Fetch API tanpa reload.
  - Tampilkan lencana confidence dan sentimen pada setiap jawaban; tampilkan saran topik kedua bila ada.
  - Tangani status 400/405/503 dengan pesan ramah.
  - **Selesai bila:** KF-01, KF-08 terpenuhi dan D1 tidak mengeksekusi skrip.

- [x] **P3.2 Implementasikan `classes/AnalyticsService.php`.**
  - `getKpi()`, `getTopicDistribution()`, `getSentimentDistribution()`, `getAuditLog()`.
  - Distribusi topik memakai `LEFT JOIN` + `COALESCE` dengan label `Fallback (Tidak Dikenali)`.
  - Audit log terbaru 20–50 baris, urut `waktu_chat` menurun (U-06).
  - **Selesai bila:** angka KPI dan distribusi sama dengan hitungan SQL langsung.

- [x] **P3.3 Implementasikan `dashboard.php`.**
  - 4 kartu KPI: total log, rata-rata confidence, rasio fallback, total keluhan negatif.
  - 2 grafik batang horizontal SVG inline: distribusi topik dan sentimen.
  - Tabel audit log: waktu, pesan, topik, confidence, sentimen, status fallback; semua teks dinamis di-escape `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
  - Penyegaran otomatis 5–10 detik sesuai keputusan U-07.
  - **Selesai bila:** KF-09, KF-10, KF-11 terpenuhi; D1 tampil ter-escape di audit log.

- [x] **P3.4 Verifikasi UI menyeluruh.**
  - Inspeksi KF-08 sampai KF-11 di peramban.
  - **Selesai bila:** semua elemen tampil dan berfungsi.

---

## Fase 4 — Pengujian, dokumentasi & rilis

- [x] **P4.1 Jalankan 30 skenario black-box (A–D).**
  - Catat hasil aktual: intent, `confidence_score`, `sentiment_label`, `is_fallback`, status Lulus/Gagal.
  - **Selesai bila:** semua skenario terisi, tidak ada status "Belum diuji".

- [x] **P4.2 Verifikasi manual dashboard (U-10).**
  - Cocokkan 4 KPI dan isi grafik dengan hitungan SQL langsung dari `tb_chat_logs`.
  - **Selesai bila:** semua angka cocok.

- [x] **P4.3 Analisis hasil tiga aspek (PRD 17.4).**
  - Tingkat kelulusan per kelompok dan keseluruhan (U-12: laporkan apa adanya).
  - Kewajaran threshold: rasio fallback dashboard vs proporsi out-of-topic 16,7%.
  - Tindak lanjut: fallback HR yang seharusnya terjawab, kasus B7/B8, kalibrasi kamus dulu sebelum threshold (0,25–0,35).
  - **Selesai bila:** kesimpulan tentang threshold 0,30 ditulis.

- [x] **P4.4 Verifikasi keamanan & integritas data.**
  - Jalankan D1–D8; inspeksi DDL FK/index; pastikan prepared statement dan escaping.
  - **Selesai bila:** seluruh butir security di [CHECKLIST.md](CHECKLIST.md) tercentang.

- [ ] **P4.5 Selesaikan dokumentasi & paket akhir.**
  - [x] Perbarui README (status implementasi, sumber data, cara jalan).
  - [x] Ekspor `database.sql` terbaru (skema final; data domain lewat `seed_hr.php`).
  - [x] Catat hasil pengujian di `HASIL_PENGUJIAN.md` dan sinkronkan `CHECKLIST.md`.
  - [ ] Laporan akhir Bab I-V, verifikasi checklist PDF, paket ZIP + laporan PDF.
  - **Selesai bila:** semua berkas siap dikumpulkan.

- [ ] **P4.6 Review Definition of Done (PRD 22).**
  - 6 dari 7 butir DoD tercentang; sisa butir paket akhir (laporan Bab I-V, ZIP, PDF).
  - **Selesai bila:** semua butir DoD tercentang.

---

## Fase 5 — Pengembangan lanjutan (opsional, di luar cakupan)

- [ ] Bandingkan Jaccard dengan TF-IDF + Cosine Similarity.
- [ ] Tambah pola dari `tb_chat_logs` secara berkala dan kalibrasi ulang threshold.
- [ ] Tambah autentikasi/kontrol akses dashboard dan integrasi HRIS aman.
- [ ] Sempurnakan kamus sinonim (`absen`, `kesehatan`).
- [ ] Perluas pengujian dengan data percakapan nyata.
