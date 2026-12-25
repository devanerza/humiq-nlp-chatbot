# CHECKLIST — Humiq

Checklist verifikasi keamanan, dependensi, dan deployment untuk prototipe lokal Humiq.
Rujukan utama: [PRD.md](PRD.md) bagian 7, 11, 12, 14, 15, 22.

> Catatan cakupan: `dashboard.php` sengaja tanpa autentikasi dan prototipe hanya untuk lingkungan lokal. Jangan paparkan aplikasi ke jaringan publik.

---

## 1. Security

### 1.1 Validasi masukan & API (KN-02, D3–D8)

- [x] `api/chat.php` hanya menerima `POST`; metode lain → HTTP 405 JSON ramah.
- [x] Pesan di-`trim` lalu dihitung dengan `mb_strlen($msg, 'UTF-8')`; panjang 1–500 diterima, di luar itu → HTTP 400.
- [x] Pesan kosong/spasi saja (0 karakter setelah trim) → 400.
- [x] Pesan 1 karakter → 200; pesan tepat 500 karakter → 200; 501 karakter → 400.
- [x] JSON tidak valid/body kosong ditangani aman (tidak fatal error; dianggap pesan kosong → 400).
- [x] Respons 400/405 tidak menambah baris di `tb_chat_logs`.
- [x] Respons galat hanya berisi `{ "error": "<pesan ramah>" }`, tanpa stack trace, SQL, path berkas, atau detail teknis.
- [x] Kegagalan DB ditangkap `catch (Throwable $e)`, dicatat lewat `error_log()`, dan menghasilkan HTTP 503 JSON ramah.
- [x] Semua respons API memakai `Content-Type: application/json; charset=utf-8`.

### 1.2 SQL Injection (KN-01, D2)

- [x] Seluruh kueri di `DatabaseManager` memakai PDO prepared statements.
- [x] Tidak ada input pengguna yang digabung langsung ke teks SQL.
- [x] Koneksi PDO memakai `ATTR_EMULATE_PREPARES = false`, `ERRMODE_EXCEPTION`, charset `utf8mb4`.
- [x] Nama tabel/kolom/urutan `ORDER BY` berasal dari kode, bukan dari request.
- [x] `' OR '1'='1'; DROP TABLE tb_chat_logs; --` diperlakukan sebagai teks biasa, umumnya fallback, dan keempat tabel tetap utuh.
- [x] Kredensial DB tidak ikut ter-commit; berkas konfigurasi lokal tidak memuat kredensial produksi.
- [ ] (Disarankan) User MySQL runtime hanya punya hak yang dibutuhkan (`SELECT`, `INSERT` untuk aplikasi); impor DDL memakai user setup terpisah. — belum diterapkan pada prototipe lokal (memakai user lokal Laragon).

### 1.3 XSS & escaping keluaran (KN-01, D1)

- [x] `dashboard.php` meng-escape semua teks dinamis dengan `htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')`, termasuk pesan audit log, nama topik, dan label grafik.
- [x] `index.php` merender gelembung dan data respons dengan `textContent`, bukan `innerHTML`.
- [x] Tidak ada `eval()` atau penyisipan input pengguna ke string HTML/atribut tanpa escaping.
- [x] `<script>alert(1)</script> slip gaji` tampil sebagai teks apa adanya di UI dan audit log, skrip tidak dieksekusi, log tersimpan.
- [x] Jika data dikirim ke JavaScript via `json_encode`, gunakan flag aman (misalnya `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`) bila relevan. — API mengembalikan JSON murni (tidak disisipkan ke HTML); dashboard merender HTML ter-escape dari server.

### 1.4 Penanganan galat & konfigurasi server

- [x] Alur API dibungkus `try-catch (Throwable $e)`.
- [x] Detail galat hanya ke `error_log()`, tidak ke pengguna.
- [x] `display_errors` dan `display_startup_errors` mati saat deployment (atau dipastikan tidak bocor ke respons). — `ini_set('display_errors', '0')` di `api/chat.php`, `index.php`, `dashboard.php`.
- [x] Berkas log tidak dapat diakses publik. — `.gitignore` mengecualikan log; `.htaccess` menolak `.log`.
- [x] Kesadaran privasi: pesan pengguna disimpan apa adanya di `tb_chat_logs`; jangan masukkan data rahasia nyata ke prototipe. — dicatat di README.

### 1.5 Paparan, akses & privasi

- [x] `dashboard.php` tanpa autentikasi hanya dijalankan di localhost/intranet; tidak dipaparkan ke internet publik.
- [x] Port web/MySQL tidak dibuka ke jaringan publik. — uji lokal `127.0.0.1`.
- [x] Tidak ada akses ke data gaji/pribadi karyawan lain; tidak ada integrasi HRIS.
- [x] Tidak ada persetujuan/otorisasi cuti otomatis dan tidak ada negosiasi sengketa ketenagakerjaan.
- [x] (Disarankan) CORS tidak dibuka wildcard; aplikasi same-origin.
- [x] (Disarankan) Header keamanan dasar: `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`.
- [x] (Disarankan) Directory listing dimatikan dan akses web ke `config/`, `classes/`, `data/` dibatasi. — `.htaccess` root + subfolder.

### 1.6 Integritas data & backup

- [x] Semua tabel InnoDB, utf8mb4; FK `ON DELETE CASCADE` untuk `tb_patterns`/`tb_responses` dan `ON DELETE SET NULL` untuk `tb_chat_logs`.
- [x] Indeks `waktu_chat`, `sentiment_label`, `is_fallback` tersedia pada `tb_chat_logs`.
- [x] Menghapus intent membuat log lama ber-`intent_id` NULL dan tetap terhitung sebagai `Fallback (Tidak Dikenali)`. — diuji dalam transaksi (rollback): pola/respons terhapus, log menjadi `NULL`.
- [x] Backup/ekspor `tb_chat_logs` sebelum reseed atau perubahan skema. — dump `db_chatbot_nlp` dibuat via `mysqldump` sebelum finalisasi.

---

## 2. Dependencies

### 2.1 Wajib

- [x] PHP 8.0+ terpasang (`php -v`). — PHP 8.4.28.
- [x] Ekstensi PHP: `pdo`, `pdo_mysql`, `mbstring`, `json` (cek `php -m`).
- [x] MySQL/MariaDB mendukung InnoDB + utf8mb4 (Laragon/XAMPP). — MySQL 8.4.3.
- [x] Web server Apache/Nginx dari Laragon/XAMPP. — Laragon tersedia; uji HTTP memakai PHP built-in server.
- [x] Peramban modern dengan dukungan Fetch API dan SVG.

### 2.2 Frontend

- [x] Tailwind CSS tersedia; pilih CDN (butuh internet) atau berkas lokal/build — catat keputusan di README. — CDN Play dipin `3.4.17`.
- [x] Tidak ada library grafik; grafik memakai SVG inline.
- [x] JavaScript murni tanpa paket npm.

### 2.3 Backend & data

- [x] Tidak ada dependency Composer/eksternal tanpa justifikasi; bila ditambah, commit `composer.json` + `composer.lock` dan dokumentasikan.
- [x] Tidak ada model ML/LLM atau API eksternal AI.
- [x] Berkas data tersedia: `data/stopwords.txt`, `data/kata-dasar.txt`, `data/new_kamusalay.csv`.
- [x] Sumber dan lisensi data pendukung dicatat di README/laporan.

### 2.4 Kebersihan repositori

- [x] `.gitignore` mengecualikan kredensial lokal/override, log, berkas editor; tidak mengecualikan berkas data wajib.
- [x] Tidak ada secret/kredensial di riwayat Git.
- [x] Versi CDN (bila dipakai) dipin, bukan URL tanpa versi.

---

## 3. Deployment (prototipe lokal Laragon/XAMPP)

### 3.1 Pra-deployment

- [ ] Semua task P0–P4 di [TASK.md](TASK.md) selesai (kecuali P5).
- [x] Pemeriksaan mandiri (assert) lulus. — `php check.php`.
- [x] README berisi prasyarat, langkah instalasi, status, sumber data, dan kredit yang benar.

### 3.2 Basis data

- [ ] Salin/letakkan proyek di direktori web Laragon/XAMPP (misalnya `C:\laragon\www\humiq\`).
- [x] MySQL berjalan; impor `database.sql` lewat phpMyAdmin/CLI; database `db_chatbot_nlp` terbentuk dengan utf8mb4.
- [x] Sesuaikan `config/database.php` (host, user, password, nama DB) untuk lingkungan lokal.
- [x] Jalankan `php seed_hr.php` setelah `NlpService` tersedia.
- [x] Verifikasi: 8 intent, 56 pola, ≥ 8 jawaban resmi, balasan fallback generik tersedia di kode.
- [x] Verifikasi `pola_bersih` tidak kosong dan contoh B1 sesuai PRD.

### 3.3 Smoke test

- [ ] Buka `index.php` di peramban: UI obrolan, tombol pertanyaan cepat, input maks 500 karakter tampil.
- [ ] Kirim pesan: request POST ke `api/chat.php` tanpa reload, jawaban muncul dengan lencana confidence dan sentimen.
- [x] `dashboard.php` menampilkan 4 KPI, 2 grafik SVG, dan tabel audit log. — diverifikasi via HTTP/HTML.
- [x] KPI dan grafik cocok dengan hitungan SQL langsung dari `tb_chat_logs`.
- [x] Uji API: 200 (pesan valid), 400 (kosong/501 karakter), 405 (GET), 503 (MySQL dimatikan) sesuai spesifikasi.
- [x] Uji D1: payload `<script>` ter-escape dan tidak dieksekusi.
- [x] Uji D2: payload SQL injection tidak mengubah tabel.
- [x] Jalankan 30 skenario black-box A–D dan catat hasilnya.

### 3.4 Hardening & paparan

- [x] Aplikasi hanya diakses dari localhost. — uji `127.0.0.1`.
- [x] `display_errors` mati; log galat tidak terekspos.
- [x] (Disarankan) Directory listing mati; akses ke `config/`, `classes/`, `data/` ditolak. — via `.htaccess` (Apache/Laragon).
- [ ] Izin berkas wajar (tidak world-writable).
- [x] Catatan keamanan di README menyebut dashboard tanpa autentikasi dan larangan paparan publik.

### 3.5 Paket & serah terima

- [x] Ekspor `database.sql` terbaru (skema + data sesuai ketentuan laporan). — `database.sql` DDL final; data domain dihasilkan `seed_hr.php`; dump backup tersimpan di luar repo.
- [x] Backup dump database tersimpan.
- [ ] Laporan akhir Bab I–V selesai; verifikasi checklist PDF.
- [ ] Paket ZIP dan laporan PDF siap.
- [ ] Seluruh butir Definition of Done (PRD 22) tercentang.
- [ ] Rollback lokal: impor ulang backup database dan kembalikan berkas versi sebelumnya bila deployment gagal.
