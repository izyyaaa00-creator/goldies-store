<?php
session_start();

header("Content-Type: application/json");
require_once 'koneksi.php';

$method = $_SERVER['REQUEST_METHOD'];
$aksi = $_GET['aksi'] ?? '';

// Melindungi endpoint khusus admin
$aksi_admin = [
    'pesanan',
    'ringkasan',
    'statistik_pesanan',
    'produk_terlaris',
    'update_status',
    'detail_pesanan'
];

if (in_array($aksi, $aksi_admin, true) && !isset($_SESSION['admin_id'])) {
    http_response_code(401);

    echo json_encode([
        "status" => false,
        "pesan" => "Akses ditolak. Silakan login sebagai admin.",
        "data" => null
    ]);

    exit;
}

// Fungsi untuk mengirim respons JSON
function kirimJSON($status, $pesan, $data = null, $kode = 200) {
    http_response_code($kode);

    echo json_encode([
        "status" => $status,
        "pesan" => $pesan,
        "data" => $data
    ]);

    exit;
}

// ==================================
// GET: Mengambil detail satu produk
// ==================================
if ($method == 'GET' && $aksi == 'detail') {

    $id = (int) ($_GET['id'] ?? 0);

    if ($id <= 0) {
        kirimJSON(false, "ID produk tidak valid", null, 400);
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM produk WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$data) {
        kirimJSON(false, "Produk tidak ditemukan", null, 404);
    }

    kirimJSON(true, "Detail produk berhasil diambil", $data);

// ==================================
// GET: Mengambil semua data produk
// ==================================
} elseif ($method == 'GET' && $aksi == 'produk') {

    $query = mysqli_query($koneksi, "SELECT * FROM produk");

    $produk = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $produk[] = $data;
    }

    kirimJSON(true, "Data produk berhasil diambil", $produk);

// ==================================
// GET: Mencari produk
// ==================================
} elseif ($method == 'GET' && $aksi == 'cari') {

    $keyword = $_GET['keyword'] ?? '';

    if ($keyword == '') {
        kirimJSON(false, "Masukkan kata kunci pencarian", null, 400);
    }

    $keyword = mysqli_real_escape_string($koneksi, $keyword);

    $query = mysqli_query($koneksi, "
        SELECT * FROM produk
        WHERE nama_produk LIKE '%$keyword%'
        OR kategori LIKE '%$keyword%'
    ");

    $produk = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $produk[] = $data;
    }

    kirimJSON(true, "Hasil pencarian produk berhasil diambil", $produk);

// ==================================
// GET: Filter produk berdasarkan kategori
// ==================================
} elseif ($method == 'GET' && $aksi == 'kategori') {

    $kategori = $_GET['nama'] ?? '';

    if ($kategori == '') {
        kirimJSON(false, "Masukkan nama kategori", null, 400);
    }

    $kategori = mysqli_real_escape_string($koneksi, $kategori);

    $query = mysqli_query($koneksi, "
        SELECT * FROM produk
        WHERE kategori = '$kategori'
    ");

    $produk = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $produk[] = $data;
    }

    kirimJSON(true, "Produk berdasarkan kategori berhasil diambil", $produk);

// ==================================
// GET: Mengurutkan produk berdasarkan harga
// ==================================
} elseif ($method == 'GET' && $aksi == 'urutkan') {

    $urutan = $_GET['urutan'] ?? 'termurah';

    if ($urutan == 'termurah') {
        $order = "ASC";
    } elseif ($urutan == 'termahal') {
        $order = "DESC";
    } else {
        kirimJSON(false, "Pilihan urutan tidak valid", null, 400);
    }

    $query = mysqli_query($koneksi, "
        SELECT * FROM produk
        ORDER BY harga $order
    ");

    $produk = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $produk[] = $data;
    }

    kirimJSON(true, "Produk berhasil diurutkan berdasarkan harga", $produk);

 // ==================================
// GET: Filter produk berdasarkan rentang harga
// ==================================
} elseif ($method == 'GET' && $aksi == 'rentang_harga') {

    $harga_min = $_GET['min'] ?? '';
    $harga_max = $_GET['max'] ?? '';

    if (!is_numeric($harga_min) || !is_numeric($harga_max)) {
        kirimJSON(false, "Masukkan rentang harga yang valid", null, 400);
    }

    $harga_min = (float) $harga_min;
    $harga_max = (float) $harga_max;

    if ($harga_min > $harga_max) {
        kirimJSON(false, "Harga minimum tidak boleh lebih besar dari harga maksimum", null, 400);
    }

    $query = mysqli_prepare($koneksi, "
        SELECT * FROM produk
        WHERE harga BETWEEN ? AND ?
        ORDER BY harga ASC
    ");

    mysqli_stmt_bind_param($query, "dd", $harga_min, $harga_max);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);

    $produk = [];

    while ($data = mysqli_fetch_assoc($hasil)) {
        $produk[] = $data;
    }

    kirimJSON(true, "Produk berdasarkan rentang harga berhasil diambil", $produk);

// ==================================
// GET: Mengambil produk yang tersedia
// ==================================
} elseif ($method == 'GET' && $aksi == 'tersedia') {

    $query = mysqli_query($koneksi, "
        SELECT * FROM produk
        WHERE stok > 0
        ORDER BY nama_produk ASC
    ");

    $produk = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $produk[] = $data;
    }

    kirimJSON(true, "Produk yang tersedia berhasil diambil", $produk);

// ==================================
// GET: Mengambil produk yang stoknya habis
// ==================================
} elseif ($method == 'GET' && $aksi == 'stok_habis') {

    $query = mysqli_query($koneksi, "
        SELECT * FROM produk
        WHERE stok = 0
        ORDER BY nama_produk ASC
    ");

    $produk = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $produk[] = $data;
    }

    kirimJSON(true, "Produk dengan stok habis berhasil diambil", $produk);

// ==================================
// GET: Ringkasan data produk
// ==================================
} elseif ($method == 'GET' && $aksi == 'ringkasan') {

    $query = mysqli_query($koneksi, "
        SELECT
            COUNT(*) AS total_produk,
            COALESCE(SUM(stok), 0) AS total_stok,
            SUM(CASE WHEN stok > 0 THEN 1 ELSE 0 END) AS produk_tersedia,
            SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END) AS produk_habis
        FROM produk
    ");

    $ringkasan = mysqli_fetch_assoc($query);

    kirimJSON(true, "Ringkasan produk berhasil diambil", $ringkasan);

// ==================================
// GET: Mengambil detail pesanan berdasarkan ID
// ==================================
} elseif ($method == 'GET' && $aksi == 'detail_pesanan') {

    $id = $_GET['id'] ?? '';

    if (!is_numeric($id) || $id <= 0) {
        kirimJSON(false, "ID pesanan tidak valid", null, 400);
    }

    $id = (int) $id;

    // Mengambil informasi utama pesanan
    $query = mysqli_prepare($koneksi, "
        SELECT * FROM pesanan
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($query, "i", $id);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);
    $pesanan = mysqli_fetch_assoc($hasil);

    if (!$pesanan) {
        kirimJSON(false, "Pesanan tidak ditemukan", null, 404);
    }

    // Mengambil daftar produk dalam pesanan
    $query_detail = mysqli_prepare($koneksi, "
        SELECT detail_pesanan.*, produk.nama_produk
        FROM detail_pesanan
        JOIN produk ON detail_pesanan.produk_id = produk.id
        WHERE detail_pesanan.pesanan_id = ?
    ");

    mysqli_stmt_bind_param($query_detail, "i", $id);
    mysqli_stmt_execute($query_detail);

    $hasil_detail = mysqli_stmt_get_result($query_detail);

    $items = [];

    while ($data = mysqli_fetch_assoc($hasil_detail)) {
        $items[] = $data;
    }

    kirimJSON(true, "Detail pesanan berhasil diambil", [
        "pesanan" => $pesanan,
        "items" => $items
    ]);

// ==================================
// GET: Mengambil riwayat pesanan berdasarkan nomor HP
// ==================================
} elseif ($method == 'GET' && $aksi == 'riwayat_pesanan') {

    $nomor_hp = trim($_GET['nomor_hp'] ?? '');

    // Memeriksa nomor HP
    if (empty($nomor_hp)) {
        kirimJSON(false, "Nomor HP wajib diisi", null, 400);
    }

    // Mengambil riwayat pesanan berdasarkan nomor HP
    $query = mysqli_prepare($koneksi, "
        SELECT id, nama_pelanggan, nomor_hp, total_harga,
               status_pesanan, created_at
        FROM pesanan
        WHERE nomor_hp = ?
        ORDER BY created_at DESC
    ");

    mysqli_stmt_bind_param($query, "s", $nomor_hp);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);

    $riwayat = [];

    while ($data = mysqli_fetch_assoc($hasil)) {
        $riwayat[] = $data;
    }

    kirimJSON(true, "Riwayat pesanan berhasil diambil", $riwayat);
    
// ==================================
// GET: Mengambil statistik pesanan
// ==================================
} elseif ($method == 'GET' && $aksi == 'statistik_pesanan') {

    $query = mysqli_query($koneksi, "
        SELECT
            COUNT(*) AS total_pesanan,
            SUM(CASE WHEN status_pesanan = 'Menunggu' THEN 1 ELSE 0 END) AS pesanan_menunggu,
            SUM(CASE WHEN status_pesanan = 'Selesai' THEN 1 ELSE 0 END) AS pesanan_selesai,
            COALESCE(SUM(
                CASE WHEN status_pesanan = 'Selesai'
                THEN total_harga ELSE 0 END
            ), 0) AS total_pendapatan
        FROM pesanan
    ");

    $statistik = mysqli_fetch_assoc($query);

    kirimJSON(true, "Statistik pesanan berhasil diambil", $statistik);

// ==================================
// GET: Melihat daftar pesanan
// ==================================
} elseif ($method == 'GET' && $aksi == 'pesanan') {

    $query = mysqli_query(
        $koneksi,
        "SELECT * FROM pesanan ORDER BY id DESC"
    );

    $pesanan = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $pesanan[] = $data;
    }

    kirimJSON(
        true,
        "Data pesanan berhasil diambil",
        $pesanan
    );

// ==================================
// GET: Melihat detail produk pesanan
// ==================================
} elseif ($method == 'GET' && $aksi == 'detail_pesanan') {

    $id_pesanan = (int) ($_GET['id'] ?? 0);

    if ($id_pesanan <= 0) {
        kirimJSON(false, "ID pesanan tidak valid", null);
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT
            p.nama_produk,
            dp.jumlah,
            dp.harga_satuan,
            dp.subtotal
         FROM detail_pesanan dp
         JOIN produk p ON dp.produk_id = p.id
         WHERE dp.pesanan_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $detail = [];

    while ($data = mysqli_fetch_assoc($result)) {
        $detail[] = $data;
    }

    kirimJSON(
        true,
        "Detail pesanan berhasil diambil",
        $detail
    );

// ==================================
// GET: Analisis Produk Terlaris
// ==================================
} elseif ($method == 'GET' && $aksi == 'produk_terlaris') {

    $query = mysqli_query($koneksi, "
        SELECT 
            p.id,
            p.nama_produk,
            SUM(dp.jumlah) AS total_terjual
        FROM detail_pesanan dp
        JOIN produk p ON dp.produk_id = p.id
        JOIN pesanan ps ON dp.pesanan_id = ps.id
        WHERE ps.status_pesanan = 'Selesai'
        GROUP BY p.id, p.nama_produk
        ORDER BY total_terjual DESC
        LIMIT 5
    ");

    $produk_terlaris = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $produk_terlaris[] = $data;
    }

    kirimJSON(true, "Analisis produk terlaris berhasil diambil", $produk_terlaris);

// ==================================
// POST: Menyimpan pesanan pelanggan
// ==================================
} elseif ($method == 'POST' && $aksi == 'pesanan') {

    $input = json_decode(file_get_contents("php://input"), true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
    kirimJSON(false, "Format JSON tidak valid", null, 400);
}
    $nama = trim($input['nama_pelanggan'] ?? '');
    $nomor = trim($input['nomor_hp'] ?? '');
    $alamat = trim($input['alamat'] ?? '');
    $items = $input['items'] ?? [];

    // Validasi data pelanggan
    if ($nama == '' || $nomor == '' || $alamat == '') {
        kirimJSON(false, "Data pelanggan belum lengkap", null, 400);
    }

    if (!preg_match('/^[0-9]{10,15}$/', $nomor)) {
    kirimJSON(false, "Format nomor HP tidak valid", null, 400);
    }

    if (!is_array($items) || count($items) == 0) {
        kirimJSON(false, "Keranjang pesanan masih kosong", null, 400);
    }

    try {
        mysqli_begin_transaction($koneksi);

        $total = 0;
        $daftarDetail = [];

        // Memeriksa produk dan menghitung total
        foreach ($items as $item) {

            $produk_id = (int) ($item['produk_id'] ?? 0);
            $jumlah = (int) ($item['jumlah'] ?? 0);

            if ($produk_id <= 0 || $jumlah <= 0) {
                throw new Exception("ID produk atau jumlah tidak valid");
            }

            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT nama_produk, harga, stok
                 FROM produk WHERE id = ? FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $produk_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $nama_produk, $harga, $stok);
            $ditemukan = mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            if (!$ditemukan) {
                throw new Exception("Produk tidak ditemukan");
            }

            if ($stok < $jumlah) {
                throw new Exception("Stok produk " . $nama_produk . " tidak mencukupi");
            }

            $subtotal = (float) $harga * $jumlah;
            $total += $subtotal;

            $daftarDetail[] = [
                "produk_id" => $produk_id,
                "jumlah" => $jumlah,
                "harga" => $harga,
                "subtotal" => $subtotal
            ];
        }

        // Menyimpan data utama pesanan
        $status = "Menunggu";

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO pesanan
            (nama_pelanggan, nomor_hp, alamat, total_harga, status_pesanan)
            VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "sssds",
            $nama, $nomor, $alamat, $total, $status
        );

        mysqli_stmt_execute($stmt);
        $pesanan_id = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt);

        // Menyimpan detail produk pesanan
        foreach ($daftarDetail as $detail) {

            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO detail_pesanan
                (pesanan_id, produk_id, jumlah, harga_satuan, subtotal)
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt, "iiidd",
                $pesanan_id,
                $detail['produk_id'],
                $detail['jumlah'],
                $detail['harga'],
                $detail['subtotal']
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Mengurangi stok produk
            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE produk SET stok = stok - ?
                 WHERE id = ? AND stok >= ?"
            );

            mysqli_stmt_bind_param(
                $stmt, "iii",
                $detail['jumlah'],
                $detail['produk_id'],
                $detail['jumlah']
            );

            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) != 1) {
                mysqli_stmt_close($stmt);
                throw new Exception("Gagal memperbarui stok produk");
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_commit($koneksi);

        kirimJSON(true, "Pesanan GOLDIES berhasil disimpan", [
            "pesanan_id" => $pesanan_id,
            "total_harga" => $total,
            "status_pesanan" => $status
        ], 201);

    } catch (Throwable $e) {

        mysqli_rollback($koneksi);

        kirimJSON(false, $e->getMessage(), null, 400);
    }
// ==================================
// POST: Mengubah status pesanan
// ==================================
} elseif ($method == 'POST' && $aksi == 'update_status') {

    $input = json_decode(file_get_contents("php://input"), true);

    if (!is_array($input)) {
        kirimJSON(false, "Format JSON tidak valid", null, 400);
    }

    $id = (int) ($input['id'] ?? 0);
    $status = trim($input['status_pesanan'] ?? '');

    if ($id <= 0 || !in_array($status, ['Menunggu', 'Selesai'], true)) {
        kirimJSON(false, "ID atau status pesanan tidak valid", null, 400);
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE pesanan SET status_pesanan = ? WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "si", $status, $id);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) == -1) {
        mysqli_stmt_close($stmt);
        kirimJSON(false, "Gagal memperbarui status pesanan", null, 500);
    }

    mysqli_stmt_close($stmt);

    kirimJSON(true, "Status pesanan berhasil diperbarui", [
        "id" => $id,
        "status_pesanan" => $status
    ]);

// ==================================
// Jika endpoint tidak ditemukan
// ==================================
} else {
    kirimJSON(false, "Endpoint tidak ditemukan", null, 404);
}
?>
