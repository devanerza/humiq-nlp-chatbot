# CHECKLIST — Humiq

Checklist verifikasi keamanan, dependensi, dan deployment untuk prototipe lokal Humiq.
Rujukan utama: [PRD.md](PRD.md) bagian 7, 11, 12, 14, 15, 22.

> Catatan cakupan: `dashboard.php` sengaja tanpa autentikasi dan prototipe hanya untuk lingkungan lokal. Jangan paparkan aplikasi ke jaringan publik.

---

## 1. Security

### 1.1 Validasi masukan & API (KN-02, D3–D8)

- [ ] `api/chat.php` hanya menerima `POST`; metode lain → HTTP 405 JSON ramah.
- [ ] Pesan di-`trim` lalu dihitung dengan `mb_strlen($msg, 'UTF-8')`; panjang 1–500 diterima, di luar itu → HTTP 400.
- [ ] Pesan kosong/spasi saja (0 karakter setelah trim) → 400.
- [ ] Pesan 1 karakter → 200; pesan tepat 500 karakter → 200; 501 karakter → 400.
- [ ] JSON tidak valid/body kosong ditangani aman (tidak fatal error; dianggap pesan kosong → 400).
- [ ] Respons 400/405 tidak menambah baris di `tb_chat_logs`.
- [ ] Respons galat hanya berisi `{ "error": "<pesan ramah>" }`, tanpa stack trace, SQL, path berkas, atau detail teknis.
- [ ] Kegagalan DB ditangkap `catch (Throwable $e)`, dicatat lewat `error_log()`, dan menghasilkan HTTP 503 JSON ramah.
- [ ] Semua respons API memakai `Content-Type: application/json; charset=utf-8`.

### 1.2 SQL Injection (KN-01, D2)

- [ ] Seluruh kueri di `DatabaseManager` memakai PDO prepared statements.
- [ ] Tidak ada input pengguna yang digabung langsung ke teks SQL.
- [ ] Koneksi PDO memakai `ATTR_EMULATE_PREPARES = false`, `ERRMODE_EXCEPTION`, charset `utf8mb4`.
- [ ] Nama tabel/kolom/urutan `ORDER BY` berasal dari kode, bukan dari request.
- [ ] `' OR '1'='1'; DROP TABLE tb_chat_logs; --` diperlakukan sebagai teks biasa, umumnya fallback, dan keempat tabel tetap utuh.
- [ ] Kredensial DB tidak ikut ter-commit; berkas konfigurasi lokal tidak memuat kredensial produksi.
- [ ] (Disarankan) User MySQL runtime hanya punya hak yang dibutuhkan (`SELECT`, `INSERT` untuk aplikasi); impor DDL memakai user setup terpisah.

### 1.3 XSS & escaping keluaran (KN-01, D1)

- [ ] `dashboard.php` meng-escape semua teks dinamis dengan `htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')`, termasuk pesan audit log, nama topik, dan label grafik.
- [ ] `index.php` merender gelembung dan data respons dengan `textContent`, bukan `innerHTML`.
- [ ] Tidak ada `eval()` atau penyisipan input pengguna ke string HTML/atribut tanpa escaping.
- [ ] `<script>alert(1)</script> slip gaji` tampil sebagai teks apa adanya di UI dan audit log, skrip tidak dieksekusi, log tersimpan.
- [ ] Jika data dikirim ke JavaScript via `json_encode`, gunakan flag aman (misalnya `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`) bila relevan.

### 1.4 Penanganan galat & konfigurasi server

- [ ] Alur API dibungkus `try-catch (Throwable $e)`.
- [ ] Detail galat hanya ke `error_log()`, tidak ke pengguna.
- [ ] `display_errors` dan `display_startup_errors` mati saat deployment (atau dipastikan tidak bocor ke respons).
- [ ] Berkas log tidak dapat diakses publik.
- [ ] Kesadaran privasi: pesan pengguna disimpan apa adanya di `tb_chat_logs`; jangan masukkan data rahasia nyata ke prototipe.

### 1.5 Paparan, akses & privasi

- [ ] `dashboard.php` tanpa autentikasi hanya dijalankan di localhost/intranet; tidak dipaparkan ke internet publik.
- [ ] Port web/MySQL tidak dibuka ke jaringan publik.
- [ ] Tidak ada akses ke data gaji/pribadi karyawan lain; tidak ada integrasi HRIS.
- [ ] Tidak ada persetujuan/otorisasi cuti otomatis dan tidak ada negosiasi sengketa ketenagakerjaan.
- [ ] (Disarankan) CORS tidak dibuka wildcard; aplikasi same-origin.
- [ ] (Disarankan) Header keamanan dasar: `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`.
- [ ] (Disarankan) Directory listing dimatikan dan akses web ke `config/`, `classes/`, `data/` dibatasi.

### 1.6 Integritas data & backup

- [ ] Semua tabel InnoDB, utf8mb4; FK `ON DELETE CASCADE` untuk `tb_patterns`/`tb_responses` dan `ON DELETE SET NULL` untuk `tb_chat_logs`.
- [ ] Indeks `waktu_chat`, `sentiment_label`, `is_fallback` tersedia pada `tb_chat_logs`.
- [ ] Menghapus intent membuat log lama ber-`intent_id` NULL dan tetap terhitung sebagai `Fallback (Tidak Dikenali)`.
- [ ] Backup/ekspor `tb_chat_logs` sebelum reseed atau perubahan skema.

---

## 2. Dependencies

### 2.1 Wajib

- [ ] PHP 8.0+ terpasang (`php -v`).
- [ ] Ekstensi PHP: `pdo`, `pdo_mysql`, `mbstring`, `json` (cek `php -m`).
- [ ] MySQL/MariaDB mendukung InnoDB + utf8mb4 (Laragon/XAMPP).
- [ ] Web server Apache/Nginx dari Laragon/XAMPP.
- [ ] Peramban modern dengan dukungan Fetch API dan SVG.

### 2.2 Frontend

- [ ] Tailwind CSS tersedia; pilih CDN (butuh internet) atau berkas lokal/build — catat keputusan di README.
- [ ] Tidak ada library grafik; grafik memakai SVG inline.
- [ ] JavaScript murni tanpa paket npm.

### 2.3 Backend & data

- [ ] Tidak ada dependency Composer/eksternal tanpa justifikasi; bila ditambah, commit `composer.json` + `composer.lock` dan dokumentasikan.
- [ ] Tidak ada model ML/LLM atau API eksternal AI.
- [ ] Berkas data tersedia: `data/stopwords.txt`, `data/kata-dasar.txt`, `data/new_kamusalay.csv`.
- [ ] Sumber dan lisensi data pendukung dicatat di README/laporan.

### 2.4 Kebersihan repositori

- [ ] `.gitignore` mengecualikan kredensial lokal/override, log, berkas editor; tidak mengecualikan berkas data wajib.
- [ ] Tidak ada secret/kredensial di riwayat Git.
- [ ] Versi CDN (bila dipakai) dipin, bukan URL tanpa versi.

---

## 3. Deployment (prototipe lokal Laragon/XAMPP)

### 3.1 Pra-deployment

- [ ] Semua task P0–P4 di [TASK.md](TASK.md) selesai (kecuali P5).
- [ ] Pemeriksaan mandiri (assert) lulus.
- [ ] README berisi prasyarat, langkah instalasi, status, sumber data, dan kredit yang benar.

### 3.2 Basis data

- [ ] Salin/letakkan proyek di direktori web Laragon/XAMPP (misalnya `C:\laragon\www\humiq\`).
- [ ] MySQL berjalan; impor `database.sql` lewat phpMyAdmin/CLI; database `db_chatbot_nlp` terbentuk dengan utf8mb4.
- [ ] Sesuaikan `config/database.php` (host, user, password, nama DB) untuk lingkungan lokal.
- [ ] Jalankan `php seed_hr.php` setelah `NlpService` tersedia.
- [ ] Verifikasi: 8 intent, 56 pola, ≥ 8 jawaban resmi, balasan fallback generik tersedia di kode.
- [ ] Verifikasi `pola_bersih` tidak kosong dan contoh B1 sesuai PRD.

### 3.3 Smoke test

- [ ] Buka `index.php` di peramban: UI obrolan, tombol pertanyaan cepat, input maks 500 karakter tampil.
- [ ] Kirim pesan: request POST ke `api/chat.php` tanpa reload, jawaban muncul dengan lencana confidence dan sentimen.
- [ ] `dashboard.php` menampilkan 4 KPI, 2 grafik SVG, dan tabel audit log.
- [ ] KPI dan grafik cocok dengan hitungan SQL langsung dari `tb_chat_logs`.
- [ ] Uji API: 200 (pesan valid), 400 (kosong/501 karakter), 405 (GET), 503 (MySQL dimatikan) sesuai spesifikasi.
- [ ] Uji D1: payload `<script>` ter-escape dan tidak dieksekusi.
- [ ] Uji D2: payload SQL injection tidak mengubah tabel.
- [ ] Jalankan 30 skenario black-box A–D dan catat hasilnya.

### 3.4 Hardening & paparan

- [ ] Aplikasi hanya diakses dari localhost.
- [ ] `display_errors` mati; log galat tidak terekspos.
- [ ] (Disarankan) Directory listing mati; akses ke `config/`, `classes/`, `data/` ditolak.
- [ ] Izin berkas wajar (tidak world-writable).
- [ ] Catatan keamanan di README menyebut dashboard tanpa autentikasi dan larangan paparan publik.

### 3.5 Paket & serah terima

- [ ] Ekspor `database.sql` terbaru (skema + data sesuai ketentuan laporan).
- [ ] Backup dump database tersimpan.
- [ ] Laporan akhir Bab I–V selesai; verifikasi checklist PDF.
- [ ] Paket ZIP dan laporan PDF siap.
- [ ] Seluruh butir Definition of Done (PRD 22) tercentang.
- [ ] Rollback lokal: impor ulang backup database dan kembalikan berkas versi sebelumnya bila deployment gagal.
