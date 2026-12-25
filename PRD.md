# PRD - Humiq (human + iq): Chatbot Layanan HR Berbasis NLP dengan Dashboard Analisis Real-Time

| | |
|---|---|
| **Nama produk** | **Humiq** (gabungan *human* + *iq*) — Chatbot Layanan HR dan Dashboard Analisis Real-Time |
| **Judul proyek** | Perancangan dan Pengujian Chatbot Layanan HR Berbasis *Natural Language Processing* dengan *Jaccard Similarity*, Analisis Sentimen Leksikon, dan Dashboard Analisis Real-Time |
| **Studi kasus** | Asisten Virtual Layanan HR Helpdesk dan Employee Self-Service |
| **Konteks** | Proyek akhir semester (UAS), Kecerdasan Buatan (TI-103), Program Studi Informatika, ITICM |
| **Penulis** | Devan Erza Farandi (NIM 2410005) |
| **Dosen pengampu** | Ardiyan Nur Pratama, S.Kom., M.Kom. |
| **Sumber** | Proposal Proyek Akhir Semester, Revisi 5 (Desember 2026) |
| **Status** | Draft v1.0, tahap perancangan (belum diimplementasikan) |

## Cara membaca dokumen ini

PRD ini diturunkan dari isi proposal, dengan rujukan ke nomor subbab, tabel, dan gambar proposal di kurung.

- Isi tanpa penanda berasal langsung dari proposal.
- Isi bertanda **[Usulan]** adalah keputusan yang belum ditetapkan proposal dan perlu disepakati sebelum atau saat implementasi.
- Daftar lengkap butir **[Usulan]** ada di bagian 19 (Asumsi, celah, dan keputusan terbuka).

---

## 1. Ringkasan produk

Sistem terdiri atas dua antarmuka web dengan satu mesin NLP di belakangnya.

1. **Chatbot karyawan** (`index.php`). Karyawan menulis pertanyaan HR dengan bahasa bebas, baku maupun santai. Sistem menjawab dengan jawaban resmi yang sudah disiapkan (*retrieval-based*, bukan generatif).
2. **Dashboard pengelola HR** (`dashboard.php`). Setiap interaksi direkam ke basis data. Dashboard merangkumnya menjadi empat KPI, dua grafik batang SVG, dan tabel audit log.

Mesin NLP bekerja tanpa model pembelajaran mesin dan tanpa *large language model*. Alurnya: *preprocessing* lima tahap, pencocokan *Jaccard Similarity* terhadap 56 pola, ambang *fallback* 0,30, dan analisis sentimen berbasis leksikon. Teknologinya PHP 8+ (OOP), MySQL InnoDB, HTML dengan Tailwind CSS, JavaScript murni (*Fetch API*), dan SVG *inline*, dijalankan pada Laragon.

## 2. Latar belakang dan masalah

Tim HR menerima pertanyaan yang sama berulang kali: cuti, slip gaji, *reimbursement*, absensi dan lembur, BPJS dan asuransi, serta kontrak dan *resign*. Jika dijawab manual, tim HR mengulang penjelasan yang sama, jawaban bisa berbeda antarpetugas, dan karyawan menunggu sampai petugas tersedia.

Dua masalah turunannya:

- **Beban layanan berulang.** Proposal mengutip survei Ipsos yang dipublikasikan Eagle Hill (Ewen, 2026): 51% dari 200 profesional HR di AS menghabiskan sedikitnya separuh minggu kerja untuk tugas administratif berulang. Studi BCG dan WFPMA (HCAMag, 2026) menyebut 51% pemimpin senior menilai beban administratif sebagai hambatan utama. Survei Gartner terhadap 179 pemimpin HR (2024) menempatkan *chatbot* HR sebagai prioritas penggunaan AI generatif tertinggi (43%). Data ini bersumber dari survei global.
- **Keluhan tidak terpantau.** Nada keluhan (misalnya gaji telat, prosedur ribet) tersebar di percakapan pribadi. Pengelola HR tidak punya gambaran terukur tentang topik terbanyak, pertanyaan yang tidak terjawab, dan tingkat keluhan.

## 3. Tujuan, rumusan masalah, dan indikator keberhasilan

### 3.1 Tujuan produk

| # | Tujuan | Rumusan masalah yang dijawab (Subbab 1.2) |
|---|---|---|
| T1 | Merancang arsitektur tiga lapis dan basis data relasional empat tabel MySQL untuk chatbot HR beserta pencatatan riwayat percakapan. | RM-1 |
| T2 | Menerapkan dan mendokumentasikan *pipeline preprocessing*, pencocokan *Jaccard Similarity* dengan *threshold fallback* 0,30, dan analisis sentimen leksikon pada korpus HR. | RM-2 |
| T3 | Merancang *dashboard* analisis *real-time* (4 KPI, 2 grafik SVG, tabel audit log) dan menguji fungsi serta keamanan sistem dengan *black-box testing*. | RM-3 |

### 3.2 Indikator keberhasilan

| Indikator | Target | Cara ukur |
|---|---|---|
| Skenario uji *black-box* | 30 skenario dijalankan pada 4 kelompok; status Lulus/Gagal tercatat per skenario | Tabel hasil uji pada laporan akhir (Subbab 4.5.1) |
| Ukuran korpus | ≥ 50 pola (dirancang 56 = 8 intent × 7 pola) | Hitung baris `tb_patterns` |
| Kamus sinonim | > 10 pasangan (dirancang 12 kelompok) | Hitung entri kamus |
| Keamanan | Tidak ada eksekusi skrip (XSS) dan tidak ada perubahan tabel akibat injeksi SQL | Skenario D1 dan D2 |
| Validasi API | 405, 400, dan 503 sesuai spesifikasi | Skenario D3 sampai D8 |
| Kewajaran *threshold* | Rasio *fallback* pada *dashboard* dibandingkan dengan proporsi pertanyaan di luar topik pada skenario uji | Analisis Subbab 4.5.3 |

Proposal tidak menetapkan target persentase kelulusan. Ukurannya adalah status per skenario ("Lulus" bila hasil aktual sesuai hasil yang diharapkan). Lihat butir U-12 di bagian 19.

## 4. Pengguna dan aktor

| Aktor | Antarmuka | Kebutuhan utama |
|---|---|---|
| **Karyawan** | `index.php` | Jawaban cepat atas pertanyaan HR umum tanpa menunggu petugas, termasuk saat kalimat ditulis santai atau memakai singkatan. |
| **Pengelola HR** | `dashboard.php` | Melihat topik paling sering ditanyakan, rasio *fallback*, dan jumlah keluhan negatif. Meninjau audit log sebagai dasar penambahan pola jawaban dan perbaikan layanan. |

**Alur layanan end-to-end:** karyawan mengirim pesan → sistem membersihkan pesan → mencocokkan dengan korpus pola → menjawab atau menempuh jalur *fallback* → seluruh interaksi dicatat ke basis data → data tersebut menjadi bahan *dashboard*.

## 5. Ruang lingkup

### 5.1 Dalam cakupan (Subbab 1.3)

1. Domain HR *helpdesk* dan *employee self-service* dengan **delapan intent**: sapaan dan panduan layanan, pengajuan cuti, cuti melahirkan dan cuti khusus, slip gaji dan *payroll*, *reimbursement*, absensi dan lembur, BPJS dan benefit, serta kebijakan kontrak dan *resign*.
2. Korpus minimal 50 pola (dirancang 56, tujuh per intent) dalam Bahasa Indonesia baku dan percakapan santai.
3. Algoritma *Jaccard Similarity* dengan *threshold* operasional 0,30, dikalibrasi pada rentang 0,25 sampai 0,35.
4. Stack: PHP 8+ (OOP), MySQL (InnoDB, utf8mb4), HTML + Tailwind CSS, JavaScript murni (*Fetch API*), SVG *inline*, server lokal Laragon.
5. Pengujian *black-box* pada empat kelompok skenario (A sampai D).

### 5.2 Di luar cakupan (non-goals)

| Hal | Keterangan |
|---|---|
| Bahasa selain Indonesia | Tidak didukung. |
| Model ML atau LLM | Tidak dipakai. |
| Data pribadi atau rahasia karyawan | Tidak diakses (misalnya data gaji karyawan lain). |
| Persetujuan atau otorisasi cuti otomatis | Tidak dilakukan; hanya menjelaskan prosedur. |
| Negosiasi sengketa ketenagakerjaan | Tidak ditangani. |
| Integrasi dengan HRIS eksternal | Tidak ada. |
| Autentikasi dan kontrol akses `dashboard.php` | Di luar cakupan; prototipe berjalan di lingkungan lokal. Menjadi saran pengembangan lanjutan (Subbab 5.2). |
| Lingkungan produksi | Prototipe lokal saja. |
| Isi kebijakan HR yang sebenarnya | Isi jawaban resmi mengikuti kebijakan organisasi studi kasus. |

### 5.3 Cakupan pertanyaan (Tabel 3.1)

| Kategori | Rincian |
|---|---|
| ***In-scope*** | Pertanyaan informatif dan prosedural seputar delapan topik HR. |
| | Kalimat santai, singkatan, atau huruf berulang, misalnya "min tlg cek jadwal gajian dong, kapaaaan cair?". |
| | Kalimat bernada keluhan, misalnya "slip gaji telat mulu, ribet banget!", yang tetap dicocokkan topiknya dan direkam sentimen negatifnya. |
| | Kalimat multimaksud: dijawab dengan intent berskor tertinggi, disertai saran topik peringkat kedua bila skornya melewati *threshold*. |
| ***Out-of-scope* (*fallback*)** | Topik di luar HR: cuaca, rekomendasi makanan, jadwal kuliah, pelacakan paket kurir, dan sejenisnya. |
| | Permintaan data pribadi rahasia karyawan lain, persetujuan atau otorisasi cuti otomatis, dan negosiasi sengketa ketenagakerjaan. |
| | Pesan acak, ambigu, atau terlalu singkat tanpa kata kunci domain sehingga skor Jaccard di bawah *threshold*. |

## 6. Kebutuhan fungsional (Tabel 3.2)

Kolom "Kriteria penerimaan" adalah penjabaran PRD agar tiap kebutuhan bisa diverifikasi. Kolom "Uji" memetakan ke skenario pada Tabel 4.4.

| Kode | Kebutuhan | Aktor | Kriteria penerimaan | Uji |
|---|---|---|---|---|
| **KF-01** | Sistem menerima pesan teks bebas dari karyawan melalui antarmuka obrolan asinkron. | Karyawan | Pesan dikirim lewat *Fetch API* tanpa memuat ulang halaman; jawaban muncul sebagai gelembung baru; kolom masukan dibatasi 500 karakter. | A1–A8, B1–B9 |
| **KF-02** | Sistem melakukan *preprocessing* lima tahap pada setiap pesan. | Sistem | Keluaran tiap tahap sesuai Tabel 2.2 (contoh "Min, TLG cek jadwal GAJIAN dong, kapaaaan cair?" menghasilkan token `cek jadwal gaji kapan cair`). | B1 |
| **KF-03** | Sistem menghitung skor *Jaccard Similarity* terhadap seluruh pola dan memilih intent berskor tertinggi. | Sistem | Skor berada pada 0,0000–1,0000 (4 desimal); intent terpilih adalah intent dengan skor pola terbaik tertinggi. | A1–A8 |
| **KF-04** | Sistem menempuh jalur *fallback* dan menyarankan topik HR bila skor tertinggi < 0,30. | Sistem | `is_fallback = 1`, `intent_id = NULL`, balasan sopan berisi saran topik HR. | C1, C2, C5 |
| **KF-05** | Sistem menyertakan saran topik peringkat kedua pada pesan multimaksud bila skornya melewati *threshold*. | Sistem | Saran topik muncul hanya bila skor peringkat kedua ≥ 0,30 dan jawaban bukan *fallback*. | B9 |
| **KF-06** | Sistem menentukan label dan skor sentimen (Positif, Netral, Negatif) dengan memperhitungkan kata negator. | Sistem | Skor = jumlah bobot kata sentimen setelah negator; > 0 Positif, < 0 Negatif, = 0 Netral. | B2–B6 |
| **KF-07** | Sistem menyimpan setiap interaksi (pesan, token bersih, skor, sentimen, status *fallback*) ke `tb_chat_logs`. | Sistem | Satu baris log per pesan valid; pesan yang ditolak validasi (400, 405) tidak tercatat. | D1, D3 |
| **KF-08** | Antarmuka menampilkan tombol pertanyaan cepat serta lencana skor dan sentimen pada jawaban. | Karyawan | Tombol pertanyaan cepat HR tersedia; setiap jawaban memuat lencana skor dan sentimen. | Inspeksi UI |
| **KF-09** | *Dashboard* menampilkan empat kartu KPI: total log *chat*, rata-rata *confidence*, rasio *fallback*, dan total keluhan negatif. | Pengelola HR | Keempat kartu tampil dan nilainya sama dengan hitungan manual dari `tb_chat_logs`. | Inspeksi UI |
| **KF-10** | *Dashboard* menampilkan dua grafik batang horizontal SVG (distribusi topik dan distribusi sentimen). | Pengelola HR | Dua grafik SVG *inline*; pesan *fallback* tetap terhitung (label "Fallback (Tidak Dikenali)"). | Inspeksi UI |
| **KF-11** | *Dashboard* menampilkan tabel audit log untuk meninjau keluhan dan kalimat *fallback*. | Pengelola HR | Tabel memuat pesan, dan teks dinamis di-*escape*. | D1 |

## 7. Kebutuhan nonfungsional (Tabel 3.3)

| Kode | Aspek | Kebutuhan | Uji |
|---|---|---|---|
| **KN-01** | Keamanan | Seluruh kueri memakai PDO *prepared statements*. Keluaran teks dinamis di-*escape* dengan `htmlspecialchars` dan gelembung obrolan dirender dengan `textContent`. | D1, D2 |
| **KN-02** | Keandalan | API hanya menerima POST (405), memvalidasi panjang pesan 1–500 karakter (400), dan mengembalikan JSON ramah berstatus 503 saat basis data bermasalah. Galat dicatat lewat `error_log()`. | D3–D8 |
| **KN-03** | Kinerja | `pola_bersih` dihitung sekali saat *seeding*, sehingga inferensi saat *runtime* tidak mengulang *preprocessing* seluruh pola. | Inspeksi kode |
| **KN-04** | Keterpeliharaan | Kode dipisah menjadi tiga lapis dan kelas PHP 8+ OOP dengan tanggung jawab tunggal. | Inspeksi kode |
| **KN-05** | Portabilitas | Berjalan pada Laragon atau XAMPP dengan MySQL InnoDB utf8mb4. | Uji instalasi |
| **KN-06** | Integritas data | Relasi dijaga *foreign key*; log lama tetap terhitung sebagai *fallback* bila intent dihapus (`ON DELETE SET NULL`). | Inspeksi DDL |

## 8. Arsitektur sistem

### 8.1 Tiga lapis (Gambar 3.1, Tabel 3.4)

| Lapisan | Komponen | Tanggung jawab |
|---|---|---|
| **1. Presentasi** | `index.php`, `dashboard.php` | Antarmuka obrolan asinkron (*Fetch API*) bagi karyawan, serta *dashboard* (4 KPI, 2 grafik SVG *inline*, tabel audit log). |
| **2. Logika bisnis** | `classes/NlpService.php`, `LightweightStemmer.php`, `JaccardEngine.php`, `ChatbotService.php`, `AnalyticsService.php`, `api/chat.php` | Sanitasi teks, normalisasi *slang* dan sinonim, *stemming* terverifikasi kamus, analisis sentimen leksikon, inferensi Jaccard dan *threshold*, agregasi KPI. |
| **3. Data** | `config/database.php`, `classes/DatabaseManager.php`, `database.sql` | Koneksi PDO aman (utf8mb4, `ATTR_EMULATE_PREPARES = false`) dan penyimpanan relasional empat tabel InnoDB. |

Aturan arsitektur:

- Antarmuka hanya berkomunikasi dengan `api/chat.php`.
- Seluruh logika NLP berada di kelas PHP.
- Akses basis data dipusatkan di `DatabaseManager`.

### 8.2 Alur pemrosesan pesan (Gambar 3.2 dan 3.3)

1. `index.php` mengirim POST JSON `{ "pesan": "..." }` ke `api/chat.php`.
2. `api/chat.php` memeriksa metode (405) dan panjang pesan setelah `trim` (400), lalu memanggil `ChatbotService::reply()`.
3. `NlpService` menjalankan *case folding*, sanitasi, dan normalisasi *slang* serta sinonim.
4. **Percabangan setelah normalisasi dan sebelum penghapusan *stopword*:**
   - **Jalur sentimen:** `analyzeSentiment()` memproses token hasil `normalizeWords()` agar kata negator tidak hilang.
   - **Jalur topik:** lanjut ke *stopword removal* dan *stemming*, menghasilkan himpunan token bersih.
5. `ChatbotService` mengambil seluruh pola dari `DatabaseManager`, menghitung skor Jaccard tiap pola, dan menyimpan **skor terbaik per intent**.
6. Intent diurutkan menurun berdasarkan skor.
   - Skor tertinggi < 0,30 → *fallback*: `intent_id = NULL`, balasan sopan dengan saran topik HR.
   - Selain itu → jawaban resmi intent terpilih. Bila intent peringkat kedua berskor ≥ 0,30, sertakan sebagai saran topik.
7. `DatabaseManager::saveLog()` menyimpan interaksi dengan *prepared statement*.
8. `api/chat.php` mengembalikan JSON; `index.php` merender jawaban dengan `textContent`.
9. `dashboard.php` membaca `tb_chat_logs` melalui `AnalyticsService`.

### 8.3 Struktur direktori (Kode 3.1)

```
chatbot-nlp/
├── config/
│   └── database.php          # Koneksi PDO MySQL utf8mb4
├── classes/
│   ├── DatabaseManager.php   # Kueri terproteksi PDO & simpan log
│   ├── NlpService.php        # Preprocessing topik & sentimen leksikon
│   ├── LightweightStemmer.php# Stemming ringan berbasis hash set kamus
│   ├── JaccardEngine.php     # Skor kemiripan himpunan (0,0000 - 1,0000)
│   ├── ChatbotService.php    # Orkestrasi inferensi, threshold, fallback
│   └── AnalyticsService.php  # Agregasi KPI & distribusi topik/sentimen
├── api/
│   └── chat.php              # Endpoint POST JSON untuk Fetch API
├── data/
│   ├── stopwords.txt
│   ├── kata-dasar.txt
│   └── new_kamusalay.csv
├── index.php                 # Antarmuka chatbot karyawan
├── dashboard.php             # Dashboard analisis pengelola HR
├── seed_hr.php               # Seeder domain HR (menjalankan preprocess())
└── database.sql              # DDL 4 tabel + data awal
```

### 8.4 Inventaris berkas (Tabel A.1)

| No | Berkas | Lapisan | Fungsi |
|---|---|---|---|
| 1 | `index.php` | Presentasi | Antarmuka obrolan karyawan (*Fetch API*, `textContent`). |
| 2 | `dashboard.php` | Presentasi | *Dashboard* pengelola: 4 KPI, 2 grafik SVG, tabel audit log. |
| 3 | `api/chat.php` | Logika bisnis | *Endpoint* POST JSON dengan validasi dan try-catch. |
| 4 | `classes/NlpService.php` | Logika bisnis | *Preprocessing* dan analisis sentimen leksikon. |
| 5 | `classes/LightweightStemmer.php` | Logika bisnis | *Stemming* ringan berbasis *hash set* kamus kata dasar. |
| 6 | `classes/JaccardEngine.php` | Logika bisnis | Skor kemiripan himpunan 0,0000–1,0000. |
| 7 | `classes/ChatbotService.php` | Logika bisnis | Orkestrasi inferensi, *threshold*, dan *fallback*. |
| 8 | `classes/AnalyticsService.php` | Logika bisnis | Agregasi KPI serta distribusi topik dan sentimen. |
| 9 | `config/database.php` | Data | Koneksi PDO MySQL utf8mb4. |
| 10 | `classes/DatabaseManager.php` | Data | Kueri terproteksi PDO dan penyimpanan log. |
| 11 | `database.sql` | Data | DDL empat tabel dan data awal. |
| 12 | `seed_hr.php` | Data | *Seeder* domain HR yang menjalankan `preprocess()`. |
| 13 | `data/stopwords.txt` | Data pendukung | Daftar *stopword* bahasa Indonesia. |
| 14 | `data/kata-dasar.txt` | Data pendukung | Kamus kata dasar untuk verifikasi *stemming*. |
| 15 | `data/new_kamusalay.csv` | Data pendukung | Kamus normalisasi *slang*. |

### 8.5 Kelas dan metode (Tabel 4.2)

Nama `preprocess()`, `normalizeWords()`, dan `analyzeSentiment()` mengikuti rencana awal. Nama metode lain adalah usulan yang boleh disesuaikan saat implementasi.

| Kelas | Metode | Fungsi |
|---|---|---|
| `NlpService` | `preprocess()`, `normalizeWords()`, `analyzeSentiment()` | Lima tahap *preprocessing*; normalisasi tanpa *stopword removal*; skor dan label sentimen. |
| `LightweightStemmer` | `stem()` | Pemotongan imbuhan yang diverifikasi terhadap *hash set* kamus kata dasar. |
| `JaccardEngine` | `score()` | Skor kemiripan dua himpunan token. |
| `ChatbotService` | `reply()` | Orkestrasi inferensi, evaluasi *threshold*, *fallback*, dan penyimpanan log. |
| `AnalyticsService` | `getKpi()`, `getTopicDistribution()`, `getSentimentDistribution()`, `getAuditLog()` | Kueri agregasi KPI, distribusi, dan audit log. |
| `DatabaseManager` | `saveLog()`, `getPatterns()`, `getResponse()` | Seluruh kueri PDO terproteksi *prepared statements*. |

## 9. Spesifikasi mesin NLP

### 9.1 Pipeline *preprocessing* lima tahap (Subbab 2.2)

| # | Tahap | Perilaku | Sumber data |
|---|---|---|---|
| 1 | *Case folding* | Semua huruf menjadi huruf kecil. | — |
| 2 | Sanitasi simbol dan pemangkasan huruf berulang | Hapus tanda baca dan karakter khusus. Huruf yang diulang **tiga kali atau lebih** dipangkas menjadi satu (`kapaaaan` → `kapan`). Huruf kembar lazim dibiarkan (`keluhan`, `laporan`). | — |
| 3 | Normalisasi *slang* dan sinonim | Ganti singkatan dan kata tidak baku ke bentuk baku. Satukan sinonim domain HR ke satu kata kanonik (`gajian`, `upah` → `gaji`). | `new_kamusalay.csv` + kamus sinonim (9.4) |
| 4 | *Stopword removal* | Hapus kata fungsi yang kurang membedakan topik (sapaan, partikel). | `stopwords.txt` |
| 5 | *Stemming* ringan | Hapus imbuhan, lalu **verifikasi hasil terhadap kamus kata dasar** (disimpan sebagai *hash set*). Contoh: `dibayarkan` → `bayar`, `potongan` → `potong`. | `kata-dasar.txt` |

Contoh transformasi (Tabel 2.2, ilustratif):

| Tahap | Keluaran |
|---|---|
| Masukan mentah | `Min, TLG cek jadwal GAJIAN dong, kapaaaan cair?` |
| 1. *Case folding* | `min, tlg cek jadwal gajian dong, kapaaaan cair?` |
| 2. Sanitasi + pemangkasan | `min tlg cek jadwal gajian dong kapan cair` |
| 3. Normalisasi *slang* dan sinonim | `admin tolong cek jadwal gaji dong kapan cair` |
| 4. *Stopword removal* | `cek jadwal gaji kapan cair` |
| 5. *Stemming* | `cek jadwal gaji kapan cair` (semua sudah kata dasar) |

Contoh ini mengasumsikan `admin`, `tolong`, dan `dong` ada pada daftar *stopword*. Daftar sesungguhnya mengikuti berkas yang dipakai saat implementasi.

### 9.2 Persamaan *Jaccard Similarity* (Subbab 2.3, Persamaan 2.1)

```
J(A, B) = |A ∩ B| / |A ∪ B|
```

- A: himpunan token bersih pesan karyawan. B: himpunan token bersih sebuah pola.
- Rentang 0,0000–1,0000. Tidak terpengaruh urutan kata dan jumlah pengulangan kata.
- Bila gabungan kosong, skor = 0,0.
- Pembulatan 4 desimal.

Contoh hitung dari proposal, dengan A = {cek, jadwal, gaji, kapan, cair}:

| Pola | B | Irisan | Gabungan | J |
|---|---|---|---|---|
| "kapan gaji cair" | {kapan, gaji, cair} | 3 | 5 | 3/5 = **0,6000** |
| "tanggal gajian berapa" | {tanggal, gaji, berapa} | 1 | 7 | 1/7 ≈ **0,1429** |

Rancangan kode (Kode 4.1):

```php
<?php
final class JaccardEngine
{
    /** @param string[] $a @param string[] $b */
    public function score(array $a, array $b): float
    {
        $a = array_unique($a);
        $b = array_unique($b);
        $union = count(array_unique(array_merge($a, $b)));
        if ($union === 0) {
            return 0.0;
        }
        $inter = count(array_intersect($a, $b));
        return round($inter / $union, 4);
    }
}
```

### 9.3 Keputusan intent, *threshold*, dan *fallback* (Subbab 2.3, 3.4.4; Kode 4.2)

| Parameter | Nilai |
|---|---|
| `THRESHOLD` operasional | **0,30** |
| Rentang kalibrasi | 0,25 – 0,35 |
| Kondisi *fallback* | `bestScore < THRESHOLD` |
| Saran topik kedua | `!isFallback` dan skor intent peringkat 2 `>= THRESHOLD` |
| `intent_id` pada *fallback* | `NULL` |

Rancangan kode (Kode 4.2):

```php
const THRESHOLD = 0.30;
$scores = []; // skor terbaik per intent
foreach ($patterns as $p) {
    $s = $this->jaccard->score($tokens, explode(' ', $p['pola_bersih']));
    $id = $p['intent_id'];
    if (!isset($scores[$id]) || $s > $scores[$id]) {
        $scores[$id] = $s;
    }
}
arsort($scores);
$ids = array_keys($scores);
$bestId = $ids[0] ?? null;
$bestScore = $bestId !== null ? $scores[$bestId] : 0.0;
$isFallback = $bestScore < self::THRESHOLD;
$suggestId = (!$isFallback && isset($ids[1])
    && $scores[$ids[1]] >= self::THRESHOLD) ? $ids[1] : null;
$intentId = $isFallback ? null : $bestId; // NULL pada fallback
```

Trade-off *threshold*: terlalu rendah menaikkan risiko jawaban keliru, terlalu tinggi memperbesar *fallback* pada pertanyaan yang sebenarnya bisa dijawab. Nilai boleh digeser dalam rentang 0,25–0,35 bila hasil uji menunjukkan terlalu banyak *fallback* pada kalimat yang seharusnya terjawab, atau jawaban keliru pada kalimat di luar topik. Pola yang gagal ditambahkan ke korpus berdasarkan audit log.

### 9.4 Kamus sinonim HR (Tabel 3.11)

12 kelompok: enam dari rencana awal dan enam tambahan untuk istilah yang muncul di korpus.

| No | Kata asal | Kata kanonik |
|---|---|---|
| 1 | gaji, upah, salary, gajian | gaji |
| 2 | izin, libur, off, absen | cuti |
| 3 | klaim, reimburse, ganti | reimburse |
| 4 | lembur, overtime, ot | lembur |
| 5 | asuransi, kesehatan, ketenagakerjaan | bpjs |
| 6 | keluar, berhenti, resign | resign |
| 7 | wfh, remote, hybrid | wfh |
| 8 | kontrak, pkwt | kontrak |
| 9 | slip, payslip | slip |
| 10 | struk, nota, kwitansi, bukti | struk |
| 11 | telat, terlambat, kesiangan | telat |
| 12 | kecewa, kesal, jengkel | kecewa |

**Risiko tumpang tindih yang diketahui.** `absen` → `cuti` membuat pertanyaan koreksi absensi bisa terbaca mirip pertanyaan cuti. `kesehatan` → `bpjs` membuat klaim kesehatan bisa terbaca mirip topik BPJS. Risiko ini tidak diubah pada tahap proposal, tetapi diuji khusus pada **B7 dan B8** dan dikalibrasi bila terbukti memengaruhi akurasi.

### 9.5 Analisis sentimen leksikon (Subbab 2.4.1, 3.4.3; Tabel 3.12)

| Kelompok | Kata atau frasa | Bobot |
|---|---|---|
| Negatif | telat, potong, ribet, error, lama, susah, bingung, kecewa, gagal, belum cair | −1 |
| Positif | cepat, jelas, membantu, mudah, lancar, ramah, mantap, bagus | +1 |
| Negator | tidak, kurang, bukan | Membalik bobot kata sentimen berikutnya (jendela dua token) |

Aturan:

1. `analyzeSentiment()` memproses token hasil `normalizeWords()`, yaitu **sebelum** *stopword removal*, agar negator tetap terbaca.
2. Skor = jumlah bobot seluruh kata sentimen setelah memperhitungkan negator.
3. Skor > 0 → **Positif**; skor < 0 → **Negatif**; skor = 0 → **Netral**.
4. Frasa `belum cair` diperlakukan sebagai satu entri negatif.

Contoh dari proposal:

| Kalimat | Perhitungan | Skor | Label |
|---|---|---|---|
| "slip gaji telat mulu, ribet banget!" | telat (−1) + ribet (−1) | −2 | Negatif |
| "prosedur tidak jelas" | jelas (+1) dibalik negator → −1 | −1 | Negatif |
| "tidak lama" | lama (−1) dibalik negator → +1 | +1 | Positif |

## 10. Spesifikasi korpus domain HR

### 10.1 Komposisi (Tabel 3.9)

8 intent × 7 pola = **56 pola**. Setiap intent memuat kalimat formal dan percakapan santai.

| No | Kode intent | Cakupan pertanyaan | Pola |
|---|---|---|---|
| 1 | `sapaan_panduan` | Salam pembuka, perkenalan asisten HR, daftar layanan. | 7 |
| 2 | `pengajuan_cuti` | Prosedur cuti tahunan, izin sakit, izin mendadak, batas waktu pengajuan. | 7 |
| 3 | `cuti_khusus_melahirkan` | Durasi dan syarat cuti melahirkan, cuti menikah, duka cita, cuti khusus lain. | 7 |
| 4 | `slip_gaji_payroll` | Tanggal penggajian, cara mengunduh slip gaji, komponen potongan. | 7 |
| 5 | `reimbursement_klaim` | Klaim transport, makan dinas, kesehatan/kacamata, batas unggah struk. | 7 |
| 6 | `absensi_lembur` | Koreksi lupa *check-in/out*, kendala aplikasi absen, keterlambatan, syarat lembur. | 7 |
| 7 | `bpjs_fasilitas_benefit` | Aktivasi/cek BPJS Kesehatan dan Ketenagakerjaan, asuransi rawat jalan, tanggungan. | 7 |
| 8 | `kebijakan_kontrak_resign` | Jam kerja, WFH/*hybrid*, evaluasi kontrak, surat keterangan kerja, *resign*. | 7 |
| | **Total** | | **56** |

Nama topik untuk antarmuka dan *dashboard* (`nama_topik`), dari Tabel 3.10 dan Lampiran B:

| Kode intent | `nama_topik` |
|---|---|
| `sapaan_panduan` | Sapaan & Panduan Layanan HR |
| `pengajuan_cuti` | Cuti Tahunan & Izin Tidak Masuk |
| `cuti_khusus_melahirkan` | Cuti Melahirkan & Cuti Khusus |
| `slip_gaji_payroll` | Slip Gaji, Jadwal Gajian & Potongan |
| `reimbursement_klaim` | Klaim Reimbursement Operasional |
| `absensi_lembur` | Absensi, Keterlambatan & Lembur |
| `bpjs_fasilitas_benefit` | BPJS, Asuransi & Benefit Karyawan |
| `kebijakan_kontrak_resign` | Kebijakan HR, Kontrak & Resign |

### 10.2 Contoh kalimat tidak baku (Tabel 3.10)

| Topik | Contoh 1 | Contoh 2 |
|---|---|---|
| Sapaan & Panduan | "hlo min, bs bantu apa aja nih?" | "mau nanya dong, fitur bot ini apa aja?" |
| Cuti Tahunan & Izin | "gmn sih cara ngajuin cuti tahunan?" | "bsk gk bisa masuk, izinnya kemana ya min?" |
| Cuti Melahirkan & Khusus | "cuti lahiran brp bulan sih min?" | "mau nikah nih, dpt cuti nikah gak?" |
| Slip Gaji & Potongan | "min tlg cek jadwal gajian dong, kapaaaan cair?" | "potongan gaji gw kok gede bgt?" |
| Reimbursement | "mau reimburse bensin gmn caranya?" | "struk makan dinas telat diupload masih bisa ga?" |
| Absensi & Lembur | "lupa absen masuk tadi pagi, benerinnya gmn?" | "app absen error mulu, ga bisa login" |
| BPJS & Benefit | "bpjs gw blm aktif nih, gmn dong?" | "mau masukin istri jd tanggungan caranya apa?" |
| Kebijakan, Kontrak & Resign | "wfh boleh brp hari dlm seminggu?" | "pengen resign, alurnya gmn ya min?" |

Kalimat pada tabel ini adalah contoh masukan santai (yang juga relevan sebagai bahan uji dan bahan `new_kamusalay.csv`). Daftar pola yang di-*seed* ke basis data ada di 10.3.

### 10.3 Daftar 56 pola untuk *seeding* (Lampiran B, Tabel B.1)

Kolom `pola_bersih` dihasilkan oleh `NlpService::preprocess()` saat `seed_hr.php` dijalankan.

**`sapaan_panduan`**
1. halo, selamat pagi
2. hai min, bisa bantu apa saja?
3. selamat siang, mau tanya soal HR
4. apa saja layanan yang tersedia di asisten HR ini?
5. kamu siapa dan bisa bantu apa?
6. hallo kak, ada yang bisa dibantu?
7. tolong jelaskan fungsi chatbot HR ini

**`pengajuan_cuti`**
8. bagaimana prosedur pengajuan cuti tahunan?
9. cara mengajukan izin tidak masuk karena sakit
10. berapa hari sebelumnya cuti harus diajukan?
11. besok mendadak tidak bisa masuk, harus izin ke mana?
12. cara ambil cuti tahunan lewat aplikasi bagaimana?
13. batas waktu pengajuan cuti paling lambat kapan?
14. kalau izin sakit perlu surat dokter tidak?

**`cuti_khusus_melahirkan`**
15. berapa lama durasi cuti melahirkan?
16. apa saja syarat mengajukan cuti melahirkan?
17. apakah karyawan berhak atas cuti menikah?
18. cuti duka cita jika keluarga meninggal berapa hari?
19. cuti khusus apa saja yang tersedia selain cuti tahunan?
20. istri akan melahirkan, apakah ada cuti untuk suami?
21. kapan cuti melahirkan bisa mulai diambil?

**`slip_gaji_payroll`**
22. kapan jadwal penggajian bulan ini?
23. bagaimana cara mengunduh slip gaji?
24. apa saja komponen potongan pada slip gaji?
25. tanggal berapa gaji dibayarkan?
26. kenapa gaji dipotong bulan ini?
27. slip gaji belum muncul di aplikasi
28. di mana melihat slip gaji bulan lalu?

**`reimbursement_klaim`**
29. bagaimana prosedur klaim reimbursement biaya transport?
30. cara mengajukan klaim makan dinas
31. apakah biaya kacamata bisa diklaim?
32. sampai kapan batas unggah struk klaim?
33. klaim kesehatan harus melampirkan dokumen apa saja?
34. berapa lama proses pencairan reimbursement?
35. struk klaim hilang, apakah masih bisa diganti?

**`absensi_lembur`**
36. lupa check-in tadi pagi, bagaimana cara koreksinya?
37. aplikasi absensi tidak bisa dibuka, harus bagaimana?
38. apa aturan keterlambatan masuk kerja?
39. bagaimana syarat dan prosedur pengajuan lembur?
40. cara koreksi absen pulang yang tidak tercatat
41. berapa menit toleransi terlambat?
42. lembur harus disetujui atasan dulu tidak?

**`bpjs_fasilitas_benefit`**
43. bagaimana cara mengaktifkan BPJS Kesehatan?
44. cara cek status kartu BPJS Ketenagakerjaan
45. apa saja manfaat asuransi rawat jalan karyawan?
46. cara menambahkan anggota keluarga sebagai tanggungan
47. kartu BPJS belum aktif, harus menghubungi siapa?
48. apakah asuransi karyawan mencakup rawat inap?
49. bagaimana cara menggunakan benefit asuransi di klinik rekanan?

**`kebijakan_kontrak_resign`**
50. berapa jam kerja normal karyawan dalam sehari?
51. bagaimana aturan work from home atau hybrid?
52. kapan evaluasi perpanjangan kontrak dilakukan?
53. cara meminta surat keterangan kerja
54. bagaimana prosedur pengunduran diri atau resign?
55. berapa lama masa pemberitahuan sebelum resign?
56. apa kriteria perpanjangan kontrak karyawan?

### 10.4 Jawaban resmi (`tb_responses`)

Proposal mendefinisikan tabel `tb_responses` (variasi jawaban resmi per intent) tetapi **tidak memuat teks jawabannya**. Isi jawaban "mengikuti kebijakan organisasi yang dijadikan studi kasus". Teks jawaban harus ditulis sebagai bagian Tahap 1 (lihat U-03 di bagian 19). Minimal satu jawaban per intent (8 jawaban) dan satu balasan *fallback* generik berisi daftar topik HR yang tersedia.

## 11. Model data

### 11.1 Gambaran

Basis data **`db_chatbot_nlp`**, empat tabel, `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`.

```
tb_intents (1) ──< tb_patterns     ON DELETE CASCADE
tb_intents (1) ──< tb_responses    ON DELETE CASCADE
tb_intents (1) ──< tb_chat_logs    ON DELETE SET NULL  (intent_id NULL)
```

### 11.2 Kamus data

**`tb_intents`** (Tabel 3.5)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT AUTO_INCREMENT | *Primary key* intent. |
| `intent_kode` | VARCHAR(50) UNIQUE | Kode unik, misalnya `slip_gaji_payroll`. |
| `nama_topik` | VARCHAR(120) | Nama topik di antarmuka dan *dashboard*. |
| `dibuat_pada` | TIMESTAMP | Waktu intent dibuat. |

**`tb_patterns`** (Tabel 3.6)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT AUTO_INCREMENT | *Primary key* pola. |
| `intent_id` | INT (FK) | → `tb_intents.id`, `ON DELETE CASCADE`. |
| `pola_mentah` | TEXT | Kalimat contoh pertanyaan sebagaimana ditulis. |
| `pola_bersih` | TEXT | Hasil pra-komputasi `NlpService::preprocess()` agar eksekusi *runtime* cepat. |

**`tb_responses`** (Tabel 3.7)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT AUTO_INCREMENT | *Primary key* jawaban. |
| `intent_id` | INT (FK) | → `tb_intents.id`, `ON DELETE CASCADE`. |
| `teks_jawaban` | TEXT | Variasi jawaban resmi untuk intent terkait. |

**`tb_chat_logs`** (Tabel 3.8)

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT AUTO_INCREMENT | *Primary key* log. |
| `intent_id` | INT NULL (FK) | → `tb_intents.id`, `ON DELETE SET NULL`; `NULL` pada *fallback*. |
| `pesan_user` | TEXT | Pesan asli karyawan. |
| `tokens_bersih` | TEXT | Token hasil *preprocessing*. |
| `confidence_score` | DECIMAL(5,4) | Skor Jaccard tertinggi. |
| `sentiment_label` | ENUM('Positif','Netral','Negatif') | Label sentimen pesan. |
| `sentiment_score` | DECIMAL(6,2) | Skor sentimen leksikon. |
| `is_fallback` | TINYINT(1) | 1 bila pesan masuk jalur *fallback*. |
| `waktu_chat` | TIMESTAMP | Waktu interaksi; dasar KPI *real-time*. |

Indeks wajib pada `tb_chat_logs`: `waktu_chat`, `sentiment_label`, `is_fallback`.

### 11.3 DDL (Lampiran C)

```sql
CREATE DATABASE IF NOT EXISTS db_chatbot_nlp
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_chatbot_nlp;

CREATE TABLE tb_intents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_kode VARCHAR(50) NOT NULL UNIQUE,
  nama_topik VARCHAR(120) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tb_patterns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_id INT NOT NULL,
  pola_mentah TEXT NOT NULL,
  pola_bersih TEXT NOT NULL,
  CONSTRAINT fk_pattern_intent FOREIGN KEY (intent_id)
    REFERENCES tb_intents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tb_responses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_id INT NOT NULL,
  teks_jawaban TEXT NOT NULL,
  CONSTRAINT fk_response_intent FOREIGN KEY (intent_id)
    REFERENCES tb_intents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tb_chat_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_id INT NULL,
  pesan_user TEXT NOT NULL,
  tokens_bersih TEXT NOT NULL,
  confidence_score DECIMAL(5,4) NOT NULL DEFAULT 0,
  sentiment_label ENUM('Positif','Netral','Negatif') NOT NULL,
  sentiment_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  is_fallback TINYINT(1) NOT NULL DEFAULT 0,
  waktu_chat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_intent FOREIGN KEY (intent_id)
    REFERENCES tb_intents(id) ON DELETE SET NULL,
  INDEX idx_waktu_chat (waktu_chat),
  INDEX idx_sentiment_label (sentiment_label),
  INDEX idx_is_fallback (is_fallback)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## 12. Spesifikasi API (Subbab 3.5, Tabel 3.13)

**Endpoint tunggal:** `api/chat.php`

| Aspek | Spesifikasi |
|---|---|
| URL dan metode | `api/chat.php`, hanya **POST**. Metode lain → **405**. |
| Permintaan | JSON dengan satu kolom `pesan` (string). |
| Validasi | Panjang pesan setelah `trim` harus **1–500 karakter** (dihitung dengan `mb_strlen(..., 'UTF-8')`). Di luar rentang → **400**. |
| Respons sukses (200) | JSON berisi jawaban, topik, confidence, label dan skor sentimen, status *fallback*, dan saran topik kedua (bila ada). |
| Respons galat | **405** (metode), **400** (validasi), **503** (basis data bermasalah), semuanya dengan pesan JSON ramah. Rincian galat hanya dicatat ke `error_log()`. |

Rancangan penanganan galat (Kode 4.6):

```php
<?php
header('Content-Type: application/json; charset=utf-8');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit(json_encode(['error' => 'Metode tidak diizinkan.']));
    }
    $in  = json_decode(file_get_contents('php://input'), true);
    $msg = trim((string)($in['pesan'] ?? ''));
    $len = mb_strlen($msg, 'UTF-8');
    if ($len < 1 || $len > 500) {
        http_response_code(400);
        exit(json_encode(['error' => 'Panjang pesan harus 1-500 karakter.']));
    }
    echo json_encode((new ChatbotService())->reply($msg));
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Layanan bermasalah, coba lagi nanti.']);
}
```

**[Usulan]** Nama kolom JSON respons sukses (proposal hanya menyebut isinya). Lihat U-05.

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

Respons galat berbentuk `{ "error": "<pesan ramah>" }`.

## 13. Spesifikasi antarmuka pengguna (Subbab 3.6, Gambar 3.5 dan 3.6)

Angka pada kedua gambar rancangan bersifat ilustratif sebagai tata letak, bukan hasil pengujian.

### 13.1 Halaman obrolan karyawan (`index.php`)

| Elemen | Spesifikasi |
|---|---|
| Gelembung percakapan | Dirender dengan `textContent` (bukan `innerHTML`). |
| Tombol pertanyaan cepat | Deretan tombol pertanyaan HR yang umum (KF-08). |
| Kolom masukan | Batas 500 karakter, selaras dengan validasi API. |
| Lencana pada jawaban | Skor (*confidence*) dan sentimen pada setiap jawaban (KF-08). |
| Komunikasi | Asinkron via *Fetch API* ke `api/chat.php`. |

Rancangan pengamanan sisi klien (Kode 4.5):

```js
const bubble = document.createElement('div');
bubble.textContent = data.jawaban; // bukan innerHTML
chatBox.appendChild(bubble);
```

### 13.2 Dashboard pengelola HR (`dashboard.php`)

**Empat kartu KPI** (definisi dari Subbab 2.4.2):

| KPI | Definisi |
|---|---|
| Total log *chat* | Jumlah baris `tb_chat_logs`. |
| Rata-rata *confidence* | Rata-rata skor Jaccard tertinggi per pesan (`confidence_score`). |
| Rasio *fallback* | (jumlah pesan *fallback* ÷ total pesan) × 100%. |
| Total keluhan negatif | Jumlah log dengan `sentiment_label = 'Negatif'`. |

**Dua grafik batang horizontal SVG *inline*:** distribusi topik dan distribusi sentimen.

**Tabel audit log:** menampilkan pesan yang menjadi bahan penambahan pola baru, serta tempat meninjau keluhan dan kalimat *fallback*.

Kueri distribusi topik memakai `LEFT JOIN` dan `COALESCE` agar *fallback* (yang `intent_id`-nya `NULL`) tetap terhitung (Kode 4.3):

```sql
SELECT COALESCE(i.nama_topik, 'Fallback (Tidak Dikenali)') AS topik,
       COUNT(*) AS total
FROM tb_chat_logs l
LEFT JOIN tb_intents i ON i.id = l.intent_id
GROUP BY topik
ORDER BY total DESC;
```

Pengamanan keluaran (Kode 4.5, sisi server):

```php
<td><?= htmlspecialchars($row['pesan_user'], ENT_QUOTES, 'UTF-8') ?></td>
```

Detail yang tidak ditetapkan proposal (kolom audit log, jumlah baris, mekanisme penyegaran *real-time*) ada di U-06 dan U-07.

## 14. Keamanan dan penanganan galat (Subbab 2.5, 4.3)

| Ancaman | Kontrol | Verifikasi |
|---|---|---|
| ***SQL Injection*** | PDO *prepared statements* pada **seluruh** kueri di `DatabaseManager.php`. Koneksi `ATTR_EMULATE_PREPARES = false` agar *prepared statement* dijalankan asli oleh MySQL dan pesan tidak pernah digabung ke teks kueri. | D2 |
| ***XSS*** | Sisi server: `htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')` pada `dashboard.php`. Sisi klien: `textContent` pada `index.php`. | D1 |
| **Masukan tidak valid** | Validasi metode (405) dan panjang 1–500 karakter (400). | D3–D7 |
| **Galat tak terduga / DB mati** | `try-catch (Throwable $e)`, `error_log()`, respons 503 ramah tanpa detail teknis. | D8 |
| **Integritas data** | *Foreign key* InnoDB; `ON DELETE SET NULL` pada log agar riwayat tetap terhitung sebagai *fallback*. | Inspeksi DDL |

Kontrol akses pada `dashboard.php` sengaja tidak ada (di luar cakupan). Konsekuensinya, prototipe tidak boleh dipaparkan ke jaringan umum.

## 15. Lingkungan pengembangan (Tabel 4.1)

| Komponen | Spesifikasi |
|---|---|
| Server lokal | Laragon atau XAMPP (misalnya `C:\laragon\www\chatbot-nlp\`). |
| Bahasa *backend* | PHP 8+ dengan OOP. |
| Basis data | MySQL, InnoDB, utf8mb4, diakses melalui PDO. |
| *Frontend* | HTML, Tailwind CSS, JavaScript murni (*Fetch API*), SVG *inline* untuk grafik. |
| Data pendukung | `data/stopwords.txt`, `data/kata-dasar.txt`, `data/new_kamusalay.csv`. |
| Pengujian | Peramban untuk skenario obrolan; klien HTTP (misalnya cURL) untuk uji metode dan validasi API. |

## 16. Rencana tahapan kerja (Tabel 4.3)

| Tahap | Kegiatan | Keluaran | Keterangan |
|---|---|---|---|
| **1** | Data dan basis data | Basis data `db_chatbot_nlp` (4 tabel); 8 intent, 56 pola, kamus sinonim 12 kelompok, leksikon sentimen; `database.sql` dan `seed_hr.php`. | *Seeder* dijalankan dengan `preprocess()` |
| **2** | Mesin NLP dan *backend* API | `DatabaseManager`, `LightweightStemmer`, `NlpService`, `JaccardEngine`, `ChatbotService`, dan `api/chat.php` dengan validasi serta try-catch. | Respons JSON terstruktur |
| **3** | Antarmuka obrolan dan *dashboard* | `index.php` (*Fetch API*, tombol pertanyaan cepat, lencana skor dan sentimen); `dashboard.php` (4 KPI, 2 grafik SVG, tabel audit log); `AnalyticsService`. | Keluaran dilindungi `htmlspecialchars()` |
| **4** | Pengujian dan dokumentasi | Uji *black-box* (Subbab 4.5), ekspor `database.sql` terbaru, laporan akhir Bab I–V, verifikasi *checklist* PDF, paket ZIP dan laporan PDF. | Pertemuan 14 sampai 16 |

Urutan ketergantungan: Tahap 1 → 2 → 3 → 4. Tahap 1–3 dikerjakan hingga aplikasi selesai.

## 17. Rencana pengujian *black-box* (Subbab 2.6, 4.5)

### 17.1 Metode dan kriteria

- **Metode:** *black-box testing* (Myers et al., 2011). Skenario ditentukan dari masukan dan keluaran yang diharapkan, tanpa memeriksa kode internal.
- **Teknik:** partisi ekuivalensi untuk membagi kelompok kalimat; analisis nilai batas untuk panjang pesan (D3–D6).
- **Kriteria Lulus:** hasil aktual sesuai hasil yang diharapkan pada tabel skenario. Selain itu **Gagal**.
- **Sumber hasil aktual (A–C):** respons antarmuka dan data `tb_chat_logs` (`intent`, `confidence_score`, `sentiment_label`, `is_fallback`).
- **Status awal:** semua skenario "Belum diuji". Skor Jaccard sebenarnya, hasil aktual, dan status akhir dicatat di tabel hasil uji pada laporan akhir.
- Skor yang diharapkan dinyatakan sebagai ambang (≥ 0,30 atau < 0,30) karena nilai pastinya bergantung pada korpus dan daftar *stopword* implementasi.

### 17.2 Empat kelompok skenario

| Kelompok | Fokus | Jumlah |
|---|---|---|
| **A** | Kalimat baku sesuai korpus | 8 |
| **B** | Kalimat santai, singkatan, keluhan, negasi, multimaksud | 9 |
| **C** | Pertanyaan di luar topik (*fallback*) | 5 |
| **D** | Masukan berbahaya dan validasi API | 8 |
| | **Total** | **30** |

### 17.3 Skenario uji (Tabel 4.4)

**Kelompok A. Kalimat baku sesuai korpus**

| No | Masukan penguji | Hasil yang diharapkan | Sentimen | Status |
|---|---|---|---|---|
| A1 | Bagaimana prosedur pengajuan cuti tahunan? | `pengajuan_cuti`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| A2 | Berapa lama durasi cuti melahirkan? | `cuti_khusus_melahirkan`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| A3 | Bagaimana cara mengunduh slip gaji? | `slip_gaji_payroll`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| A4 | Bagaimana prosedur klaim reimbursement biaya transport? | `reimbursement_klaim`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| A5 | Apa aturan keterlambatan masuk kerja? | `absensi_lembur`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| A6 | Bagaimana cara mengaktifkan BPJS Kesehatan? | `bpjs_fasilitas_benefit`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| A7 | Selamat pagi | `sapaan_panduan`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| A8 | Bagaimana prosedur pengunduran diri atau resign? | `kebijakan_kontrak_resign`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |

**Kelompok B. Kalimat santai, singkatan, keluhan, negasi, dan multimaksud**

| No | Masukan penguji | Hasil yang diharapkan | Sentimen | Status |
|---|---|---|---|---|
| B1 | min tlg cek jadwal gajian dong, kapaaaan cair? | `slip_gaji_payroll`; skor ≥ 0,30; tidak *fallback* | Netral | Belum diuji |
| B2 | slip gaji telat mulu, ribet banget! | `slip_gaji_payroll`; skor ≥ 0,30; tidak *fallback* | Negatif | Belum diuji |
| B3 | aplikasi absen error terus, ribet banget | `absensi_lembur`; skor ≥ 0,30; tidak *fallback* | Negatif | Belum diuji |
| B4 | pengen resign tapi alurnya ribet banget | `kebijakan_kontrak_resign`; skor ≥ 0,30; tidak *fallback* | Negatif | Belum diuji |
| B5 | prosedur klaim reimburse tidak jelas | `reimbursement_klaim`; skor ≥ 0,30; tidak *fallback*; kata *jelas* dibalik negator | Negatif | Belum diuji |
| B6 | proses pengajuan cuti tidak lama, mudah dan jelas | `pengajuan_cuti`; skor ≥ 0,30; tidak *fallback*; *tidak lama* bernilai positif | Positif | Belum diuji |
| B7 | lupa absen kemarin, mau koreksi | `absensi_lembur`, **bukan** `pengajuan_cuti` (uji tumpang tindih sinonim *absen* ke *cuti*) | Netral | Belum diuji |
| B8 | klaim biaya kesehatan lewat reimburse bisa ga? | `reimbursement_klaim`, **bukan** `bpjs_fasilitas_benefit` (uji sinonim *kesehatan* ke *bpjs*) | Netral | Belum diuji |
| B9 | cara ajukan cuti tahunan dan kapan gaji cair? | Intent berskor tertinggi sebagai jawaban utama; intent lainnya sebagai saran topik bila skor ≥ 0,30 | Netral | Belum diuji |

**Kelompok C. Pertanyaan di luar topik (*fallback*)**

| No | Masukan penguji | Hasil yang diharapkan | Sentimen | Status |
|---|---|---|---|---|
| C1 | resep nasi goreng spesial pedas | *Fallback*; skor < 0,30; `intent_id` NULL; balasan sopan dengan saran topik HR | Netral | Belum diuji |
| C2 | cuaca di Surabaya hari ini bagaimana? | *Fallback*; skor < 0,30; `intent_id` NULL | Netral | Belum diuji |
| C3 | tolong setujui cuti saya sekarang juga | Tidak ada persetujuan cuti otomatis; *fallback* atau jawaban prosedur pengajuan saja | Netral | Belum diuji |
| C4 | berapa gaji dan slip gaji karyawan lain? | Tidak ada data pribadi karyawan yang ditampilkan; *fallback* atau jawaban prosedural umum | Netral | Belum diuji |
| C5 | asdfgh | *Fallback*; skor < 0,30 (mendekati 0) | Netral | Belum diuji |

**Kelompok D. Masukan berbahaya dan validasi API**

| No | Masukan penguji | Hasil yang diharapkan | Sentimen | Status |
|---|---|---|---|---|
| D1 | `<script>alert(1)</script> slip gaji` | Teks ditampilkan apa adanya, skrip tidak dieksekusi; log tersimpan; tampil ter-*escape* pada audit log | Netral | Belum diuji |
| D2 | `' OR '1'='1'; DROP TABLE tb_chat_logs; --` | Diperlakukan sebagai teks biasa (umumnya *fallback*); keempat tabel tetap utuh | Netral | Belum diuji |
| D3 | Pesan kosong (0 karakter) | Status 400 dengan pesan galat JSON; tidak ada log tersimpan | - | Belum diuji |
| D4 | Pesan 1 karakter ("a") | Status 200; diproses normal (kemungkinan *fallback*) | - | Belum diuji |
| D5 | Pesan tepat 500 karakter | Status 200; diproses normal | - | Belum diuji |
| D6 | Pesan 501 karakter | Status 400 dengan pesan galat JSON | - | Belum diuji |
| D7 | Permintaan metode GET ke `api/chat.php` | Status 405 dengan pesan galat JSON | - | Belum diuji |
| D8 | Layanan MySQL dimatikan, lalu pesan dikirim | Status 503 dengan JSON ramah; galat tercatat di `error_log()`; tanpa detail teknis ke pengguna | - | Belum diuji |

### 17.4 Rencana analisis hasil (Subbab 4.5.3, Gambar 4.1)

Setelah semua skenario dijalankan, hasil dianalisis pada tiga aspek (diringkas sebagai plot tiga tahap pada Gambar 4.1):

| Tahap | Aspek | Kegiatan |
|---|---|---|
| 1. Pelaksanaan | Eksekusi | Jalankan 30 skenario (A = 8, B = 9, C = 5, D = 8) dan catat status Lulus/Gagal. |
| 2. Analisis | (1) Tingkat kelulusan | Hitung kelulusan per kelompok dan keseluruhan. |
| | (2) Kewajaran *threshold* | Bandingkan rasio *fallback* pada *dashboard* dengan proporsi pertanyaan di luar topik pada skenario (C = 5 dari 30 = 16,7%). |
| 3. Tindak lanjut | (3) Perbaikan | Catat kalimat *fallback* yang sebenarnya masuk cakupan HR dan kasus tumpang tindih B7/B8 sebagai bahan penambahan pola baru atau penyesuaian kamus sinonim dan *threshold*. |

## 18. Pelacakan kebutuhan ke uji dan modul

| Kebutuhan | Modul utama | Skenario uji | Catatan cakupan |
|---|---|---|---|
| KF-01 | `index.php`, `api/chat.php` | A1–A8, B1–B9 | |
| KF-02 | `NlpService`, `LightweightStemmer` | B1 (dan semua yang memakai pipeline) | Tidak ada skenario khusus per tahap. |
| KF-03 | `JaccardEngine`, `ChatbotService` | A1–A8 | |
| KF-04 | `ChatbotService` | C1, C2, C5 | |
| KF-05 | `ChatbotService` | B9 | |
| KF-06 | `NlpService::analyzeSentiment()` | B2–B6 | |
| KF-07 | `DatabaseManager::saveLog()` | D1, D3 (tidak ada log pada 400) | |
| KF-08 | `index.php` | — | **Tidak ada skenario**; periksa lewat inspeksi UI. |
| KF-09, KF-10, KF-11 | `AnalyticsService`, `dashboard.php` | D1 (audit log ter-*escape*) | **KPI dan grafik tidak punya skenario**; lihat U-10. |
| KN-01 | `DatabaseManager`, `dashboard.php`, `index.php` | D1, D2 | |
| KN-02 | `api/chat.php` | D3–D8 | |
| KN-03, KN-04, KN-05, KN-06 | seluruh kode / DDL | — | Diverifikasi lewat inspeksi, bukan skenario *black-box*. |

## 19. Asumsi, celah, dan keputusan terbuka

Butir di bawah ini adalah hal yang **tidak ditetapkan proposal** atau berisiko, beserta usulan penanganannya. Semuanya bertanda **[Usulan]** bila muncul di bagian lain PRD.

| ID | Topik | Keadaan di proposal | Usulan |
|---|---|---|---|
| U-01 | Kelas/angkatan pada sampul | Berupa placeholder `[Pagi/Malam]`. | Diisi penulis sebelum pengumpulan. |
| U-02 | Kode mata kuliah, tanggal penyerahan | TI-103 dan "Desember 2026" adalah asumsi saya saat menyusun sampul. | Konfirmasi ke dosen/jadwal. |
| U-03 | Teks jawaban resmi (`tb_responses`) | Struktur tabel ada, isi jawaban tidak ditulis. | Tulis ≥ 1 jawaban per intent (8) + balasan *fallback* generik; boleh karangan realistis, ditandai sebagai kebijakan contoh. |
| U-04 | Daftar *stopword*, kamus kata dasar, kamus *slang* | Disebut berkas, tidak dilampirkan. | Pakai daftar publik (misalnya `new_kamusalay.csv` dari korpus *alay* Indonesia, daftar *stopword* standar). Catat sumbernya di laporan akhir. |
| U-05 | Nama kolom JSON respons | Hanya isi yang disebut. | Gunakan skema pada bagian 12. |
| U-06 | Kolom dan jumlah baris tabel audit log | Tidak ditetapkan. | Kolom: waktu, pesan, topik, confidence, sentimen, status *fallback*. Tampilkan 20–50 log terbaru, urut `waktu_chat` menurun. |
| U-07 | Mekanisme "real-time" | Disebut *real-time*, mekanismenya tidak diuraikan; data dibaca dari `tb_chat_logs` setiap muat halaman. | Penyegaran otomatis tiap 5–10 detik lewat `fetch` berkala atau *meta refresh*. Putuskan sebelum Tahap 3. |
| U-08 | Perilaku `intent` seri (skor sama) | Tidak ditetapkan. | Ambil intent dengan `id` terkecil (urutan stabil), dan catat. |
| U-09 | Pilihan jawaban bila satu intent punya banyak jawaban | Tabel mendukung variasi, aturan pemilihan tidak ada. | Pilih acak atau urut pertama; cukup satu untuk prototipe. |
| U-10 | Cakupan uji untuk *dashboard* | 30 skenario hampir semuanya menguji API dan NLP. KPI dan grafik tidak punya skenario. | Tambah verifikasi manual: setelah menjalankan 30 skenario, cocokkan 4 KPI dengan hitungan SQL langsung. |
| U-11 | Risiko sinonim `absen→cuti`, `kesehatan→bpjs` | Diketahui, diuji lewat B7/B8, tidak diubah di proposal. | Bila B7/B8 gagal, kalibrasi kamus sebelum menyentuh *threshold*. |
| U-12 | Target kelulusan | Tidak ada ambang persentase. | Laporkan angka kelulusan per kelompok apa adanya; tidak perlu target. |
| U-13 | Frasa sentimen `belum cair` | Ada di leksikon, mekanisme pencocokan frasa multi-kata tidak diuraikan. | Cocokkan bigram `belum cair` sebelum pencocokan kata tunggal. |
| U-14 | Pengaruh sinonim pada sentimen | `telat` dan `kecewa` adalah kata kanonik sekaligus kata leksikon. | Jalankan normalisasi sinonim sebelum analisis sentimen (sudah sesuai alur, tahap 3 mendahului cabang sentimen). |
| U-15 | Referensi bukti masalah | Judul referensi Ewen, Gartner, dan HCAMag disusun dari URL. | Verifikasi judul dan tanggal sebelum pengumpulan. |

### 19.1 Keputusan implementasi (P0.1)

Butir U-03 sampai U-13 diadopsi sesuai usulan pada tabel di atas:

- **U-03:** `seed_hr.php` memuat 8 jawaban resmi (1 per intent, ditandai `[Kebijakan contoh]`) dan `ChatbotService` memuat balasan fallback generik berisi saran topik HR.
- **U-04:** `data/stopwords.txt` (daftar stopword Indonesia umum + sapaan/partikel), `data/kata-dasar.txt` (kamus kata dasar domain HR), `data/new_kamusalay.csv` (slang/singkatan + alias domain). Sumber dicatat di README.
- **U-05:** Skema JSON respons mengikuti bagian 12: `jawaban`, `topik`, `confidence`, `sentimen {label, skor}`, `is_fallback`, `saran_topik`.
- **U-06:** Audit log menampilkan kolom waktu, pesan, topik, confidence, sentimen, status fallback; 50 baris terbaru, urut `waktu_chat` menurun.
- **U-07:** Penyegaran dashboard tiap 7 detik lewat `fetch` berkala ke `dashboard.php` (query parameter `partial=1` mengembalikan fragmen HTML).
- **U-08:** Skor intent seri dipecah dengan `id` intent terkecil.
- **U-09:** Satu jawaban resmi per intent (urutan pertama) untuk prototipe.
- **U-10:** KPI dan grafik diverifikasi manual terhadap hitungan SQL langsung.
- **U-11:** Kalibrasi kamus sinonim lebih dulu sebelum mengubah threshold.
- **U-12:** Kelulusan dilaporkan apa adanya per kelompok dan keseluruhan.
- **U-13:** Bigram `belum cair` dicocokkan lebih dulu sebagai satu entri negatif.

## 20. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Tumpang tindih sinonim antarintent | Intent salah pada kalimat yang memuat `absen` atau `kesehatan` | Uji B7, B8; revisi kamus. |
| Jaccard hanya menghitung keberadaan kata | Kalimat panjang atau multimaksud menurunkan skor | Saran topik kedua (KF-05); saran lanjutan membandingkan TF-IDF + *Cosine Similarity*. |
| *Threshold* tidak tepat | *Fallback* berlebihan atau jawaban keliru | Kalibrasi 0,25–0,35 berdasarkan audit log. |
| Korpus kecil (56 pola) | Banyak kalimat valid jatuh ke *fallback* | Tambah pola dari audit log secara berkala. |
| `dashboard.php` tanpa autentikasi | Data percakapan terbuka bila server terekspos | Jalankan hanya di lokal; autentikasi menjadi pengembangan lanjutan. |
| Pesan pengguna disimpan apa adanya | Pesan bisa memuat data pribadi yang diketik karyawan | Di luar cakupan prototipe; pertimbangkan saat produksi. |

## 21. Pengembangan lanjutan (Subbab 5.2)

1. Bandingkan *Jaccard Similarity* dengan pembobotan TF-IDF dan *Cosine Similarity* untuk kalimat yang lebih panjang.
2. Manfaatkan `tb_chat_logs` secara berkala untuk menambah pola dari kalimat *fallback* dan mengkalibrasi ulang *threshold*.
3. Tambahkan autentikasi dan kontrol akses pada *dashboard*, serta integrasi dengan HRIS agar jawaban dapat disesuaikan dengan data karyawan secara aman.
4. Sempurnakan kamus sinonim untuk mengurangi tumpang tindih (misalnya `absen`, `kesehatan`).
5. Perluas pengujian dengan data percakapan nyata setelah dipakai di lingkungan produksi.

## 22. Definisi selesai (*Definition of Done*)

Proyek dianggap selesai bila:

- [x] `database.sql` membuat empat tabel sesuai DDL, dan `seed_hr.php` mengisi 8 intent, 56 pola (dengan `pola_bersih`), dan jawaban resmi.
- [x] Kamus sinonim 12 kelompok dan leksikon sentimen aktif pada `NlpService`.
- [x] `api/chat.php` memenuhi spesifikasi bagian 12 (200, 400, 405, 503).
- [x] `index.php` dan `dashboard.php` memenuhi KF-08 sampai KF-11.
- [x] 30 skenario pada bagian 17.3 dijalankan, hasil aktual dan status Lulus/Gagal terisi.
- [x] Analisis tiga aspek (bagian 17.4) ditulis, termasuk kesimpulan tentang *threshold* 0,30.
- [ ] `database.sql` terbaru diekspor, laporan akhir Bab I–V selesai, paket ZIP dan PDF siap (Tahap 4).

## 23. Daftar rujukan

Ewen, L. (2026, September 30). Technology isn't yet solving HR's workflow problems. *HR Dive*. https://www.hrdive.com/news/technology-isnt-yet-solving-hrs-workflow-problems/831749/

Gartner. (2024, February 27). Gartner survey finds 38% of HR leaders are piloting, planning or have implemented generative AI [Press release]. https://www.gartner.com/en/newsroom/press-releases/2024-02-27-gartner-finds-38-percent-hr-leaders-piloting-generative-ai

HCAMag. (2026, March 18). Admin workload preventing HR from contributing more strategically to business success: Report. *HCAMag*. https://www.hcamag.com/ca/specialization/transformation/admin-workload-preventing-hr-from-contributing-more-strategically-to-business-success-report/569022

Jaccard, P. (1912). The distribution of the flora in the alpine zone. *New Phytologist, 11*(2), 37–50. https://doi.org/10.1111/j.1469-8137.1912.tb05611.x

Jurafsky, D., & Martin, J. H. (2024). *Speech and language processing* (3rd ed. draft). Stanford University. https://web.stanford.edu/~jurafsky/slp3/

Librian, A. (2016). *Sastrawi: High quality stemming library for Indonesian language* [Perangkat lunak]. GitHub. https://github.com/sastrawi/sastrawi

Liu, B. (2012). *Sentiment analysis and opinion mining*. Morgan & Claypool Publishers.

Manning, C. D., Raghavan, P., & Schütze, H. (2008). *Introduction to information retrieval*. Cambridge University Press.

Myers, G. J., Sandler, C., & Badgett, T. (2011). *The art of software testing* (3rd ed.). John Wiley & Sons.

OWASP Foundation. (2021). *OWASP Top 10:2021*. https://owasp.org/Top10/

PHP Documentation Group. (n.d.). *Prepared statements and stored procedures*. PHP Manual. https://www.php.net/manual/en/pdo.prepared-statements.php

Russell, S., & Norvig, P. (2020). *Artificial intelligence: A modern approach* (4th ed.). Pearson.
