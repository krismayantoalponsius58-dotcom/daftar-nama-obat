<?php
/**
 * Koneksi database PDO SQLite + inisialisasi tabel dan data contoh otomatis.
 */

declare(strict_types=1);

define('APP_NAME', 'Daftar Nama Obat');
define('DB_PATH', __DIR__ . '/../data/obat.sqlite');

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dataDir = dirname(DB_PATH);
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    $isNewDb = !is_file(DB_PATH) || filesize(DB_PATH) === 0;

    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = WAL;');

    initializeSchema($pdo);

    if ($isNewDb) {
        seedInitialData($pdo);
    }

    seedHospitalAndRoomData($pdo);

    return $pdo;
}

function initializeSchema(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS kategori (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL UNIQUE,
            deskripsi TEXT NOT NULL DEFAULT '',
            warna TEXT NOT NULL DEFAULT '#0f766e',
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS rumah_sakit (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kode_rs TEXT NOT NULL UNIQUE,
            nama_rs TEXT NOT NULL UNIQUE,
            alamat TEXT NOT NULL DEFAULT '',
            telepon TEXT NOT NULL DEFAULT '',
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS ruangan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            rumah_sakit_id INTEGER NOT NULL,
            kode_ruangan TEXT NOT NULL,
            nama_ruangan TEXT NOT NULL,
            lantai TEXT NOT NULL DEFAULT '',
            jenis_ruangan TEXT NOT NULL DEFAULT 'Gudang Farmasi',
            penanggung_jawab TEXT NOT NULL DEFAULT '',
            keterangan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
            UNIQUE (rumah_sakit_id, kode_ruangan),
            FOREIGN KEY (rumah_sakit_id) REFERENCES rumah_sakit(id) ON DELETE RESTRICT
        );

        CREATE TABLE IF NOT EXISTS obat (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kode_obat TEXT NOT NULL UNIQUE,
            nama_obat TEXT NOT NULL,
            nama_generik TEXT NOT NULL DEFAULT '',
            kategori_id INTEGER NOT NULL,
            ruangan_id INTEGER DEFAULT NULL,
            bentuk TEXT NOT NULL DEFAULT 'Tablet',
            satuan TEXT NOT NULL DEFAULT 'Strip',
            dosis TEXT NOT NULL DEFAULT '',
            stok INTEGER NOT NULL DEFAULT 0 CHECK (stok >= 0),
            stok_minimum INTEGER NOT NULL DEFAULT 10 CHECK (stok_minimum >= 0),
            harga INTEGER NOT NULL DEFAULT 0 CHECK (harga >= 0),
            tanggal_kedaluwarsa TEXT DEFAULT NULL,
            produsen TEXT NOT NULL DEFAULT '',
            lokasi_rak TEXT NOT NULL DEFAULT '',
            golongan TEXT NOT NULL DEFAULT 'Obat Bebas',
            catatan TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
            updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
            FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT,
            FOREIGN KEY (ruangan_id) REFERENCES ruangan(id) ON DELETE SET NULL
        );

        CREATE INDEX IF NOT EXISTS idx_obat_nama ON obat(nama_obat);
        CREATE INDEX IF NOT EXISTS idx_obat_kategori ON obat(kategori_id);
        CREATE INDEX IF NOT EXISTS idx_obat_golongan ON obat(golongan);
        CREATE INDEX IF NOT EXISTS idx_obat_exp ON obat(tanggal_kedaluwarsa);
        CREATE INDEX IF NOT EXISTS idx_ruangan_rs ON ruangan(rumah_sakit_id);
    SQL);

    // Migrasi aman untuk database lama yang belum memiliki kolom ruangan_id
    $cols = $pdo->query('PRAGMA table_info(obat)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('ruangan_id', $cols, true)) {
        $pdo->exec('ALTER TABLE obat ADD COLUMN ruangan_id INTEGER DEFAULT NULL REFERENCES ruangan(id) ON DELETE SET NULL');
    }

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_obat_ruangan ON obat(ruangan_id);');
}

function seedInitialData(PDO $pdo): void
{
    $kategoriCount = (int) $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
    if ($kategoriCount > 0) {
        return;
    }

    $categories = [
        ['Analgesik & Antipiretik', 'Pereda nyeri dan penurun demam', '#0f766e'],
        ['Antibiotik', 'Obat untuk infeksi bakteri (sesuai resep dokter)', '#0369a1'],
        ['Vitamin & Suplemen', 'Penunjang daya tahan dan nutrisi tubuh', '#d97706'],
        ['Batuk & Flu', 'Meredakan batuk, pilek, dan hidung tersumbat', '#4f46e5'],
        ['Pencernaan', 'Obat maag, diare, mual, dan gangguan lambung', '#059669'],
        ['Alergi', 'Antihistamin untuk gatal dan reaksi alergi', '#be123c'],
        ['Antiseptik & Luka', 'Pembersih luka dan perawatan luar', '#64748b'],
    ];

    $insertKat = $pdo->prepare(
        'INSERT INTO kategori (nama, deskripsi, warna) VALUES (:nama, :deskripsi, :warna)'
    );

    $catMap = [];
    foreach ($categories as [$nama, $deskripsi, $warna]) {
        $insertKat->execute([
            ':nama'      => $nama,
            ':deskripsi' => $deskripsi,
            ':warna'     => $warna,
        ]);
        $catMap[$nama] = (int) $pdo->lastInsertId();
    }

    $d = static fn(string $offset): string => date('Y-m-d', strtotime($offset));

    $medicines = [
        [
            'OBT-001', 'Paracetamol 500 mg', 'Acetaminophen',
            $catMap['Analgesik & Antipiretik'], 'Tablet', 'Strip', '500 mg',
            45, 15, 5000, $d('+14 months'), 'Kimia Farma', 'Rak A-01',
            'Obat Bebas', 'Diminum sesudah makan bila demam atau nyeri.',
        ],
        [
            'OBT-002', 'Amoxicillin 500 mg', 'Amoxicillin Trihydrate',
            $catMap['Antibiotik'], 'Kapsul', 'Strip', '500 mg',
            18, 10, 12000, $d('+10 months'), 'Dexa Medica', 'Rak B-02',
            'Obat Keras', 'Wajib resep dokter. Habiskan sesuai aturan pakai.',
        ],
        [
            'OBT-003', 'Vitamin C 500 mg', 'Asam Askorbat',
            $catMap['Vitamin & Suplemen'], 'Tablet', 'Strip', '500 mg',
            60, 20, 8000, $d('+18 months'), 'Kalbe Farma', 'Rak C-01',
            'Suplemen/Vitamin', 'Simpan di tempat sejuk dan kering.',
        ],
        [
            'OBT-004', 'Antasida DOEN', 'Aluminium & Magnesium Hidroksida',
            $catMap['Pencernaan'], 'Tablet', 'Strip', '200 mg / 200 mg',
            7, 10, 4000, $d('+8 months'), 'Indofarma', 'Rak A-03',
            'Obat Bebas', 'Kunyah 1 jam sebelum makan atau saat perih.',
        ],
        [
            'OBT-005', 'Cetirizine 10 mg', 'Cetirizine Hydrochloride',
            $catMap['Alergi'], 'Tablet', 'Strip', '10 mg',
            25, 10, 9000, $d('+12 months'), 'Sanbe Farma', 'Rak B-04',
            'Obat Bebas Terbatas', 'Dapat menyebabkan kantuk pada sebagian orang.',
        ],
        [
            'OBT-006', 'OBH Combi Batuk Berdahak', 'Succus Liquiritiae & Amonium Klorida',
            $catMap['Batuk & Flu'], 'Sirup', 'Botol', '100 ml',
            5, 8, 22000, $d('+20 days'), 'Combiphar', 'Rak D-01',
            'Obat Bebas Terbatas', 'Kocok dahulu sebelum diminum.',
        ],
        [
            'OBT-007', 'Ibuprofen 400 mg', 'Ibuprofen',
            $catMap['Analgesik & Antipiretik'], 'Tablet', 'Strip', '400 mg',
            0, 10, 7500, $d('+9 months'), 'Pharos', 'Rak A-02',
            'Obat Bebas Terbatas', 'Stok habis, segera lakukan pemesanan ulang.',
        ],
        [
            'OBT-008', 'Betadine Solution 30 ml', 'Povidone Iodine 10%',
            $catMap['Antiseptik & Luka'], 'Tetes', 'Botol', '30 ml',
            16, 6, 18500, $d('+22 months'), 'Mahakam Beta Farma', 'Rak E-01',
            'Obat Bebas', 'Hanya untuk pemakaian luar pada luka ringan.',
        ],
        [
            'OBT-009', 'Oralit 200', 'Natrium & Kalium Klorida, Glukosa',
            $catMap['Pencernaan'], 'Puyer/Serbuk', 'Sachet', '4.1 g',
            80, 25, 2000, $d('+16 months'), 'Phapros', 'Rak A-04',
            'Obat Bebas', 'Larutkan 1 sachet ke dalam 200 ml air matang.',
        ],
        [
            'OBT-010', 'Loratadine 10 mg', 'Loratadine',
            $catMap['Alergi'], 'Tablet', 'Strip', '10 mg',
            14, 10, 10000, $d('+15 months'), 'Novell', 'Rak B-05',
            'Obat Keras', 'Antihistamin non-sedatif untuk alergi.',
        ],
        [
            'OBT-011', 'Salep Hydrocortisone 2.5%', 'Hydrocortisone Acetate',
            $catMap['Antiseptik & Luka'], 'Salep', 'Tube', '5 g',
            3, 5, 11000, $d('-12 days'), 'Kimia Farma', 'Rak E-03',
            'Obat Keras', 'Perhatian: sudah melewati tanggal kedaluwarsa, segera pisahkan!',
        ],
        [
            'OBT-012', 'Neurobion Forte', 'Vitamin B1, B6, B12',
            $catMap['Vitamin & Suplemen'], 'Tablet', 'Strip', '10 tablet',
            22, 10, 42000, $d('+11 months'), 'Merck', 'Rak C-03',
            'Suplemen/Vitamin', 'Menjaga kesehatan sistem saraf.',
        ],
    ];

    $insertObat = $pdo->prepare(<<<'SQL'
        INSERT INTO obat (
            kode_obat, nama_obat, nama_generik, kategori_id, bentuk, satuan, dosis,
            stok, stok_minimum, harga, tanggal_kedaluwarsa, produsen, lokasi_rak,
            golongan, catatan
        ) VALUES (
            :kode_obat, :nama_obat, :nama_generik, :kategori_id, :bentuk, :satuan, :dosis,
            :stok, :stok_minimum, :harga, :tanggal_kedaluwarsa, :produsen, :lokasi_rak,
            :golongan, :catatan
        )
    SQL);

    foreach ($medicines as $m) {
        $insertObat->execute([
            ':kode_obat'           => $m[0],
            ':nama_obat'           => $m[1],
            ':nama_generik'        => $m[2],
            ':kategori_id'         => $m[3],
            ':bentuk'              => $m[4],
            ':satuan'              => $m[5],
            ':dosis'               => $m[6],
            ':stok'                => $m[7],
            ':stok_minimum'        => $m[8],
            ':harga'               => $m[9],
            ':tanggal_kedaluwarsa' => $m[10],
            ':produsen'            => $m[11],
            ':lokasi_rak'          => $m[12],
            ':golongan'            => $m[13],
            ':catatan'             => $m[14],
        ]);
    }
}

function generateNextKodeObat(PDO $pdo): string
{
    $stmt = $pdo->query("SELECT kode_obat FROM obat WHERE kode_obat LIKE 'OBT-%'");
    $max = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $kode) {
        if (preg_match('/^OBT-(\d+)$/', (string) $kode, $matches)) {
            $num = (int) $matches[1];
            if ($num > $max) {
                $max = $num;
            }
        }
    }
    return sprintf('OBT-%03d', $max + 1);
}

function generateNextKodeRS(PDO $pdo): string
{
    $stmt = $pdo->query("SELECT kode_rs FROM rumah_sakit WHERE kode_rs LIKE 'RS-%'");
    $max = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $kode) {
        if (preg_match('/^RS-(\d+)$/', (string) $kode, $matches)) {
            $num = (int) $matches[1];
            if ($num > $max) {
                $max = $num;
            }
        }
    }
    return sprintf('RS-%03d', $max + 1);
}

function seedHospitalAndRoomData(PDO $pdo): void
{
    $rsCount = (int) $pdo->query('SELECT COUNT(*) FROM rumah_sakit')->fetchColumn();
    if ($rsCount > 0) {
        return;
    }

    $hospitals = [
        [
            'RS-001',
            'RSUD Koja',
            'Jl. Deli No. 4, RT.11/RW.7, Kel. Koja, Kec. Koja, Jakarta Utara 14220',
            '(021) 43938478',
            'RSUD Kelas B milik Pemprov DKI Jakarta | WA Humas: 0821-2298-5653 / 0813-1791-919 | Website: https://rsudkoja.jakarta.go.id',
        ],
        ['RS-002', 'RS Medika Nusantara', 'Jl. Jend. Sudirman No. 112, Jakarta', '(021) 5556789', 'Rumah sakit rujukan swasta'],
        ['RS-003', 'RS Citra Kasih', 'Jl. Ahmad Yani No. 28, Surabaya', '(031) 8284567', 'Rumah sakit umum dan klinik spesialis'],
    ];

    $insRs = $pdo->prepare(
        'INSERT INTO rumah_sakit (kode_rs, nama_rs, alamat, telepon, keterangan) VALUES (:kode, :nama, :alamat, :telepon, :ket)'
    );

    $rsMap = [];
    foreach ($hospitals as [$kode, $nama, $alamat, $telepon, $ket]) {
        $insRs->execute([
            ':kode'    => $kode,
            ':nama'    => $nama,
            ':alamat'  => $alamat,
            ':telepon' => $telepon,
            ':ket'     => $ket,
        ]);
        $rsMap[$kode] = (int) $pdo->lastInsertId();
    }

    $rooms = [
        ['RS-001', 'GDG-01', 'Gudang Farmasi Pusat', '', 'Gudang Farmasi', '', 'Penyimpanan stok utama Instalasi Farmasi RSUD Koja'],
        ['RS-001', 'APT-RJ', 'Apotek Rawat Jalan', '', 'Apotek Rawat Jalan', '', 'Layanan resep pasien rawat jalan (umum & BPJS)'],
        ['RS-001', 'APT-RI', 'Apotek Rawat Inap', '', 'Apotek Rawat Inap', '', 'Layanan resep & distribusi obat pasien rawat inap'],
        ['RS-001', 'IGD-01', 'Instalasi Gawat Darurat (IGD)', '', 'IGD', '', 'Buka 24 jam (triase, observasi, trauma)'],
        ['RS-001', 'IGD-PONEK', 'IGD Persalinan / PONEK', '', 'IGD', '', 'Pelayanan Obstetri Neonatal Emergensi Komprehensif'],
        ['RS-001', 'ICU-01', 'Ruang ICU', '', 'ICU', '', 'Intensive Care Unit (pengawasan medis 24 jam)'],
        ['RS-001', 'ICCU-01', 'Ruang ICCU / ICVCU', '', 'ICU', '', 'Perawatan intensif jantung'],
        ['RS-001', 'HCU-01', 'Ruang HCU', '', 'ICU', '', 'High Care Unit'],
        ['RS-001', 'NICU-01', 'Ruang NICU', '', 'ICU', '', 'Neonatal Intensive Care Unit (khusus bayi baru lahir)'],
        ['RS-001', 'PICU-01', 'Ruang PICU', '', 'ICU', '', 'Pediatric Intensive Care Unit (khusus anak)'],
        ['RS-001', 'PERINA-01', 'Perinatologi', '', 'Lainnya', '', 'Perawatan bayi baru lahir / perinatologi'],
        ['RS-001', 'VK-01', 'VK (Kamar Bersalin)', '', 'Lainnya', '', 'Ruang tindakan persalinan'],
        ['RS-001', 'RI-A', 'Rawat Inap Gedung A', 'Gedung A', 'Lainnya', '', 'Perawatan Kelas III, II, I, VIP & VVIP'],
        ['RS-001', 'RI-B', 'Rawat Inap Gedung B', 'Gedung B', 'Lainnya', '', 'Perawatan Kelas III, II, I, VIP & VVIP'],
        ['RS-001', 'RI-C', 'Rawat Inap Gedung C', 'Gedung C', 'Lainnya', '', 'Perawatan Kelas III, II, I, VIP & VVIP'],
        ['RS-001', 'RI-D', 'Rawat Inap Gedung D', 'Gedung D', 'Lainnya', '', 'Perawatan Kelas III, II, I, VIP & VVIP'],
        ['RS-002', 'GDG-01', 'Gudang Utama', 'Lt. 1', 'Gudang Farmasi', 'apt. Hendra Wijaya', 'Gudang induk RS Medika'],
        ['RS-002', 'APT-RI', 'Apotek Rawat Inap', 'Lt. 2', 'Apotek Rawat Inap', 'apt. Sari Puspita', 'Distribusi obat pasien rawat inap'],
        ['RS-002', 'OK-01', 'Depo Ruang Operasi', 'Lt. 3', 'Ruang Operasi', 'Ns. Fajar Nugroho', 'Kebutuhan bedah & anestesi'],
        ['RS-003', 'POL-01', 'Depo Poli Umum', 'Lt. 1', 'Poli / Klinik', 'apt. Maya Anggraini', 'Pelayanan poliklinik umum'],
        ['RS-003', 'GDG-01', 'Gudang Obat', 'Lt. 1', 'Gudang Farmasi', 'apt. Dimas Kurniawan', 'Penyimpanan persediaan cadangan'],
    ];

    $insRoom = $pdo->prepare(<<<'SQL'
        INSERT INTO ruangan (rumah_sakit_id, kode_ruangan, nama_ruangan, lantai, jenis_ruangan, penanggung_jawab, keterangan)
        VALUES (:rs_id, :kode, :nama, :lantai, :jenis, :pj, :ket)
    SQL);

    $roomIds = [];
    foreach ($rooms as [$rsKode, $kode, $nama, $lantai, $jenis, $pj, $ket]) {
        $insRoom->execute([
            ':rs_id'  => $rsMap[$rsKode],
            ':kode'   => $kode,
            ':nama'   => $nama,
            ':lantai' => $lantai,
            ':jenis'  => $jenis,
            ':pj'     => $pj,
            ':ket'    => $ket,
        ]);
        $roomIds[$rsKode . ':' . $kode] = (int) $pdo->lastInsertId();
    }

    // Distribusikan data obat awal yang belum memiliki ruangan_id
    $assignments = [
        'OBT-001' => 'RS-001:APT-RJ',
        'OBT-002' => 'RS-001:GDG-01',
        'OBT-003' => 'RS-001:APT-RJ',
        'OBT-004' => 'RS-001:IGD-01',
        'OBT-005' => 'RS-002:APT-RI',
        'OBT-006' => 'RS-003:POL-01',
        'OBT-007' => 'RS-001:IGD-01',
        'OBT-008' => 'RS-002:OK-01',
        'OBT-009' => 'RS-003:GDG-01',
        'OBT-010' => 'RS-002:APT-RI',
        'OBT-011' => 'RS-002:GDG-01',
        'OBT-012' => 'RS-001:ICU-01',
    ];

    $updObat = $pdo->prepare('UPDATE obat SET ruangan_id = :ruangan_id WHERE kode_obat = :kode AND ruangan_id IS NULL');
    foreach ($assignments as $kodeObat => $roomKey) {
        if (isset($roomIds[$roomKey])) {
            $updObat->execute([
                ':ruangan_id' => $roomIds[$roomKey],
                ':kode'       => $kodeObat,
            ]);
        }
    }
}
