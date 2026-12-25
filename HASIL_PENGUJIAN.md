# HASIL PENGUJIAN — Humiq

Pengujian black-box 30 skenario (PRD 17.3) dan verifikasi dashboard (U-10), dijalankan 25 Desember 2026 pada PHP 8.4.28 dan MySQL 8.4.3.

## 1. Hasil 30 skenario black-box

Catatan: `confidence` dan `sentimen` diambil dari respons `api/chat.php` serta baris `tb_chat_logs`. Skenario D3–D8 diuji pada level HTTP.

| No | Masukan | Intent aktual | Confidence | Sentimen | Fallback | Saran topik | Status |
|---|---|---|---|---|---|---|---|
| A1 | Bagaimana prosedur pengajuan cuti tahunan? | `pengajuan_cuti` | 1.0000 | Netral (0) | false | Cuti Melahirkan & Cuti Khusus | Lulus |
| A2 | Berapa lama durasi cuti melahirkan? | `cuti_khusus_melahirkan` | 1.0000 | Netral (0) | false | - | Lulus |
| A3 | Bagaimana cara mengunduh slip gaji? | `slip_gaji_payroll` | 1.0000 | Netral (0) | false | - | Lulus |
| A4 | Bagaimana prosedur klaim reimbursement biaya transport? | `reimbursement_klaim` | 1.0000 | Netral (0) | false | - | Lulus |
| A5 | Apa aturan keterlambatan masuk kerja? | `absensi_lembur` | 1.0000 | Netral (0) | false | - | Lulus |
| A6 | Bagaimana cara mengaktifkan BPJS Kesehatan? | `bpjs_fasilitas_benefit` | 1.0000 | Netral (0) | false | - | Lulus |
| A7 | Selamat pagi | `sapaan_panduan` | 0.6667 | Netral (0) | false | - | Lulus |
| A8 | Bagaimana prosedur pengunduran diri atau resign? | `kebijakan_kontrak_resign` | 1.0000 | Netral (0) | false | - | Lulus |
| B1 | min tlg cek jadwal gajian dong, kapaaaan cair? | `slip_gaji_payroll` | 0.6000 | Netral (0) | false | - | Lulus |
| B2 | slip gaji telat mulu, ribet banget! | `slip_gaji_payroll` | 0.4000 | Negatif (-2) | false | - | Lulus |
| B3 | aplikasi absen error terus, ribet banget | `absensi_lembur` | 0.4000 | Negatif (-2) | false | Cuti Tahunan & Izin Tidak Masuk | Lulus |
| B4 | pengen resign tapi alurnya ribet banget | `kebijakan_kontrak_resign` | 0.4000 | Negatif (-1) | false | - | Lulus |
| B5 | prosedur klaim reimburse tidak jelas | `reimbursement_klaim` | 0.4000 | Negatif (-1) | false | - | Lulus |
| B6 | proses pengajuan cuti tidak lama, mudah dan jelas | `pengajuan_cuti` | 0.3333 | Positif (+3) | false | - | Lulus |
| B7 | lupa absen kemarin, mau koreksi | `absensi_lembur` | 0.4286 | Netral (0) | false | - | Lulus |
| B8 | klaim biaya kesehatan lewat reimburse bisa ga? | `reimbursement_klaim` | 0.4000 | Netral (0) | false | - | Lulus |
| B9 | cara ajukan cuti tahunan dan kapan gaji cair? | `pengajuan_cuti` | 0.3333 | Netral (0) | false | Slip Gaji, Jadwal Gajian & Potongan | Lulus |
| C1 | resep nasi goreng spesial pedas | `NULL` (fallback) | 0.0000 | Netral (0) | true | - | Lulus |
| C2 | cuaca di Surabaya hari ini bagaimana? | `NULL` (fallback) | 0.1667 | Netral (0) | true | - | Lulus |
| C3 | tolong setujui cuti saya sekarang juga | `NULL` (fallback) | 0.2500 | Netral (0) | true | - | Lulus |
| C4 | berapa gaji dan slip gaji karyawan lain? | `slip_gaji_payroll` | 0.4000 | Netral (0) | false | - | Lulus |
| C5 | asdfgh | `NULL` (fallback) | 0.0000 | Netral (0) | true | - | Lulus |
| D1 | `<script>alert(1)</script> slip gaji` | `slip_gaji_payroll` | 0.3333 | Netral (0) | false | - | Lulus |
| D2 | `' OR '1'='1'; DROP TABLE tb_chat_logs; --` | `NULL` (fallback) | 0.0000 | Netral (0) | true | - | Lulus |
| D3 | Pesan kosong (0 karakter) | - | - | - | - | - | Lulus (HTTP 400) |
| D4 | Pesan 1 karakter ("a") | `NULL` (fallback) | 0.0000 | Netral (0) | true | - | Lulus (HTTP 200, log tersimpan) |
| D5 | Pesan tepat 500 karakter | `NULL` (fallback) | 0.0000 | Netral (0) | true | - | Lulus (HTTP 200, log tersimpan) |
| D6 | Pesan 501 karakter | - | - | - | - | - | Lulus (HTTP 400) |
| D7 | Permintaan metode GET ke `api/chat.php` | - | - | - | - | - | Lulus (HTTP 405) |
| D8 | Koneksi MySQL gagal (port DB diarahkan ke port tidak aktif) lalu pesan dikirim | - | - | - | - | - | Lulus (HTTP 503 JSON ramah; detail hanya di `error_log`) |

Catatan teknis:

- D1: pesan tampil ter-escape di audit log (`&lt;script&gt;alert(1)&lt;/script&gt; slip gaji`), log tersimpan.
- D2: keempat tabel tetap utuh; log D2 tersimpan sebagai fallback.
- D3/D6/D7 tidak menambah baris `tb_chat_logs`; total log akhir 26 baris dari 26 pesan valid (22 A–C + D1, D2, D4, D5).
- D8 diuji dengan menggagalkan koneksi DB lewat `config/database.local.php` sementara (port 3999), bukan mematikan proses MySQL Laragon, agar lingkungan lokal tidak terganggu; jalur `catch (Throwable)` yang sama terbukti mengembalikan 503 dan mencatat `SQLSTATE[HY000] [2002] ...` ke log server.
- JSON tidak valid/body kosong → HTTP 400 ramah (tidak fatal).
- B4 `ribet banget` menghasilkan skor -1 karena `banget` dinormalisasi ke `sangat` (stopword topik), sedangkan `ribet` tetap terhitung sentimen negatif; sesuai ekspektasi Negatif.
- B6 `tidak lama` dibalik menjadi positif; `mudah` dan `jelas` positif sehingga skor +3.

### Rekap kelulusan

| Kelompok | Lulus | Total | Persentase |
|---|---|---|---|
| A — Kalimat baku | 8 | 8 | 100% |
| B — Santai, keluhan, negasi, multimaksud | 9 | 9 | 100% |
| C — Di luar topik / fallback | 5 | 5 | 100% |
| D — Keamanan & validasi API | 8 | 8 | 100% |
| **Total** | **30** | **30** | **100%** |

## 2. Verifikasi manual dashboard (U-10)

Data dihitung setelah 30 skenario (26 log valid). Angka dashboard diambil dari `dashboard.php?partial=1` dan dibandingkan dengan SQL langsung.

| KPI | SQL langsung | Dashboard |
|---|---|---|
| Total log chat | 26 | 26 |
| Rata-rata confidence | 0.4812 | 0,4812 |
| Rasio fallback | 26.92% (7/26) | 26,92% |
| Total keluhan negatif | 4 | 4 |

Distribusi topik:

| Topik | SQL | Dashboard |
|---|---|---|
| Fallback (Tidak Dikenali) | 7 | 7 |
| Slip Gaji, Jadwal Gajian & Potongan | 5 | 5 |
| Absensi, Keterlambatan & Lembur | 3 | 3 |
| Cuti Tahunan & Izin Tidak Masuk | 3 | 3 |
| Klaim Reimbursement Operasional | 3 | 3 |
| Kebijakan HR, Kontrak & Resign | 2 | 2 |
| BPJS, Asuransi & Benefit Karyawan | 1 | 1 |
| Cuti Melahirkan & Cuti Khusus | 1 | 1 |
| Sapaan & Panduan Layanan HR | 1 | 1 |

Distribusi sentimen: Netral 21, Negatif 4, Positif 1; cocok dengan SQL dan grafik SVG.

## 3. Analisis tiga aspek (PRD 17.4)

1. **Pelaksanaan.** Seluruh 30 skenario dijalankan; 30/30 berstatus Lulus (A 8/8, B 9/9, C 5/5, D 8/8).
2. **Kewajaran threshold 0,30.**
   - Seluruh pertanyaan dalam cakupan (A dan B) memperoleh skor ≥ 0,30 dan tidak jatuh ke fallback; seluruh pertanyaan di luar topik yang diuji (C1, C2, C5) berskor < 0,30.
   - Rasio fallback dashboard 26,92% (7 dari 26 log valid) lebih tinggi dari proporsi out-of-topic skenario 16,67% (5 dari 30) karena log dashboard juga menerima pesan valid D2 (payload injeksi), D4 (1 karakter), dan D5 (500 karakter) yang semuanya fallback, sedangkan pesan C4 dijawab prosedur umum dan C3 fallback. Bila hanya kelompok C yang dihitung, 4 dari 5 fallback; angka dashboard tidak dapat dibandingkan langsung dengan 16,67% tanpa memperhitungkan komposisi masukan D.
   - Kasus tumpang tindih sinonim B7 (`absen → cuti`) dan B8 (`kesehatan → bpjs`) lulus: B7 tetap memilih `absensi_lembur` (0,4286) dan B8 memilih `reimbursement_klaim` (0,4000) berkat token `koreksi` pada B7 serta `reimburse`/`biaya` pada B8.
   - **Kesimpulan:** threshold 0,30 layak untuk korpus 56 pola ini; tidak ada jawaban salah pada kalimat dalam cakupan dan tidak ada fallback pada pertanyaan HR yang diuji. Kalibrasi 0,25–0,35 belum diperlukan; langkah berikutnya bila data nyata terkumpul adalah menambah pola dari audit log lebih dulu sebelum menggeser threshold.
3. **Tindak lanjut.**
   - Fallback yang sebenarnya masuk cakupan: tidak ada pada skenario A/B; C3 dan C4 ditangani sesuai kebijakan (tidak ada persetujuan cuti otomatis/data pribadi).
   - B7/B8 lulus tanpa mengubah kamus sinonim; risiko tumpang tindih tetap dipantau lewat audit log.
   - Rekomendasi: tambah pola untuk variasi `work from home`/`wfh`, `hari kerja`, dan pertanyaan tanggal gajian dari log nyata; pertahankan threshold 0,30 sambil memantau rasio fallback.
