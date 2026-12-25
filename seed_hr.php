<?php

require_once __DIR__ . '/classes/NlpService.php';
require_once __DIR__ . '/classes/DatabaseManager.php';

$intents = [
    [
        'kode' => 'sapaan_panduan',
        'topik' => 'Sapaan & Panduan Layanan HR',
        'patterns' => [
            'halo, selamat pagi',
            'hai min, bisa bantu apa saja?',
            'selamat siang, mau tanya soal HR',
            'apa saja layanan yang tersedia di asisten HR ini?',
            'kamu siapa dan bisa bantu apa?',
            'hallo kak, ada yang bisa dibantu?',
            'tolong jelaskan fungsi chatbot HR ini',
        ],
        'responses' => [
            '[Kebijakan contoh] Halo! Saya Humiq, asisten virtual HR helpdesk. Saya dapat membantu pertanyaan seputar cuti, slip gaji & payroll, reimbursement, absensi & lembur, BPJS & benefit, serta kontrak & resign.',
        ],
    ],
    [
        'kode' => 'pengajuan_cuti',
        'topik' => 'Cuti Tahunan & Izin Tidak Masuk',
        'patterns' => [
            'bagaimana prosedur pengajuan cuti tahunan?',
            'cara mengajukan izin tidak masuk karena sakit',
            'berapa hari sebelumnya cuti harus diajukan?',
            'besok mendadak tidak bisa masuk, harus izin ke mana?',
            'cara ambil cuti tahunan lewat aplikasi bagaimana?',
            'batas waktu pengajuan cuti paling lambat kapan?',
            'kalau izin sakit perlu surat dokter tidak?',
        ],
        'responses' => [
            '[Kebijakan contoh] Pengajuan cuti tahunan dilakukan melalui aplikasi HR minimal 3 hari kerja sebelumnya. Untuk izin sakit mendadak, ajukan izin tidak masuk dan lampirkan surat dokter bila sakit lebih dari 1 hari. Sisa cuti dan persetujuan mengikuti kebijakan perusahaan.',
        ],
    ],
    [
        'kode' => 'cuti_khusus_melahirkan',
        'topik' => 'Cuti Melahirkan & Cuti Khusus',
        'patterns' => [
            'berapa lama durasi cuti melahirkan?',
            'apa saja syarat mengajukan cuti melahirkan?',
            'apakah karyawan berhak atas cuti menikah?',
            'cuti duka cita jika keluarga meninggal berapa hari?',
            'cuti khusus apa saja yang tersedia selain cuti tahunan?',
            'istri akan melahirkan, apakah ada cuti untuk suami?',
            'kapan cuti melahirkan bisa mulai diambil?',
        ],
        'responses' => [
            '[Kebijakan contoh] Cuti melahirkan diberikan 3 bulan (sekitar 90 hari) sesuai ketentuan, cuti menikah 3 hari kerja, dan cuti duka cita 2-3 hari untuk keluarga inti. Lampirkan dokumen pendukung (surat dokter, buku nikah, atau akta) melalui aplikasi HR.',
        ],
    ],
    [
        'kode' => 'slip_gaji_payroll',
        'topik' => 'Slip Gaji, Jadwal Gajian & Potongan',
        'patterns' => [
            'kapan jadwal penggajian bulan ini?',
            'bagaimana cara mengunduh slip gaji?',
            'apa saja komponen potongan pada slip gaji?',
            'tanggal berapa gaji dibayarkan?',
            'kenapa gaji dipotong bulan ini?',
            'slip gaji belum muncul di aplikasi',
            'di mana melihat slip gaji bulan lalu?',
        ],
        'responses' => [
            '[Kebijakan contoh] Penggajian dijadwalkan setiap tanggal 25. Slip gaji dapat diunduh di menu Payroll > Slip Gaji aplikasi HR setelah tanggal penggajian. Komponen potongan mencakup pajak, BPJS, pinjaman, dan ketidakhadiran sesuai kebijakan.',
        ],
    ],
    [
        'kode' => 'reimbursement_klaim',
        'topik' => 'Klaim Reimbursement Operasional',
        'patterns' => [
            'bagaimana prosedur klaim reimbursement biaya transport?',
            'cara mengajukan klaim makan dinas',
            'apakah biaya kacamata bisa diklaim?',
            'sampai kapan batas unggah struk klaim?',
            'klaim kesehatan harus melampirkan dokumen apa saja?',
            'berapa lama proses pencairan reimbursement?',
            'struk klaim hilang, apakah masih bisa diganti?',
        ],
        'responses' => [
            '[Kebijakan contoh] Klaim reimbursement diajukan melalui aplikasi HR dengan mengunggah struk/nota paling lambat 14 hari kerja setelah transaksi dan disetujui atasan. Klaim transport, makan dinas, dan kacamata mengikuti batas benefit yang berlaku.',
        ],
    ],
    [
        'kode' => 'absensi_lembur',
        'topik' => 'Absensi, Keterlambatan & Lembur',
        'patterns' => [
            'lupa check-in tadi pagi, bagaimana cara koreksinya?',
            'aplikasi absensi tidak bisa dibuka, harus bagaimana?',
            'apa aturan keterlambatan masuk kerja?',
            'bagaimana syarat dan prosedur pengajuan lembur?',
            'cara koreksi absen pulang yang tidak tercatat',
            'berapa menit toleransi terlambat?',
            'lembur harus disetujui atasan dulu tidak?',
        ],
        'responses' => [
            '[Kebijakan contoh] Koreksi lupa check-in/check-out diajukan melalui menu Absensi paling lambat 2 hari kerja dengan persetujuan atasan. Kendala aplikasi dilaporkan ke HR IT; toleransi keterlambatan 15 menit dan lembur harus disetujui atasan sebelum dilakukan.',
        ],
    ],
    [
        'kode' => 'bpjs_fasilitas_benefit',
        'topik' => 'BPJS, Asuransi & Benefit Karyawan',
        'patterns' => [
            'bagaimana cara mengaktifkan BPJS Kesehatan?',
            'cara cek status kartu BPJS Ketenagakerjaan',
            'apa saja manfaat asuransi rawat jalan karyawan?',
            'cara menambahkan anggota keluarga sebagai tanggungan',
            'kartu BPJS belum aktif, harus menghubungi siapa?',
            'apakah asuransi karyawan mencakup rawat inap?',
            'bagaimana cara menggunakan benefit asuransi di klinik rekanan?',
        ],
        'responses' => [
            '[Kebijakan contoh] BPJS Kesehatan dan Ketenagakerjaan diaktifkan setelah data karyawan diverifikasi; cek status di menu Benefit. Perubahan tanggungan keluarga diajukan dengan KK dan akta kelahiran. Klaim rawat jalan menggunakan fasilitas klinik rekanan sesuai benefit.',
        ],
    ],
    [
        'kode' => 'kebijakan_kontrak_resign',
        'topik' => 'Kebijakan HR, Kontrak & Resign',
        'patterns' => [
            'berapa jam kerja normal karyawan dalam sehari?',
            'bagaimana aturan work from home atau hybrid?',
            'kapan evaluasi perpanjangan kontrak dilakukan?',
            'cara meminta surat keterangan kerja',
            'bagaimana prosedur pengunduran diri atau resign?',
            'berapa lama masa pemberitahuan sebelum resign?',
            'apa kriteria perpanjangan kontrak karyawan?',
        ],
        'responses' => [
            '[Kebijakan contoh] Jam kerja normal 40 jam per minggu (8 jam/hari, Senin-Jumat); WFH/hybrid mengikuti persetujuan atasan maksimal 2 hari seminggu. Evaluasi kontrak dilakukan 30 hari sebelum berakhir. Surat keterangan kerja diajukan ke HR; resign diajukan minimal 30 hari sebelumnya.',
        ],
    ],
];

try {
    $nlp = new NlpService();
    $payload = [];
    foreach ($intents as $intent) {
        $patterns = [];
        foreach ($intent['patterns'] as $raw) {
            $clean = $nlp->preprocess($raw);
            if ($clean === '') {
                throw new RuntimeException('pola_bersih kosong untuk pola: ' . $raw);
            }
            $patterns[] = ['mentah' => $raw, 'bersih' => $clean];
        }
        $intent['patterns'] = $patterns;
        $payload[] = $intent;
    }

    $manager = new DatabaseManager();
    $result = $manager->seedCorpus($payload);
    echo sprintf(
        "Seed selesai: %d intent, %d pola, %d respons.\n",
        $result['intents'],
        $result['patterns'],
        $result['responses']
    );
} catch (Throwable $e) {
    fwrite(STDERR, 'Seed gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
