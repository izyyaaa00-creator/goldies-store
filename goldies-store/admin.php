<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | GOLDIES</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<a href="logout.php" class="btn-logout">Logout</a>
    <header>
        <h1>GOLDIES Admin</h1>
        <p>Dashboard Pengelolaan Toko</p>
    </header>

    <main>
        <section class="business-insight">
            <h2>Business Insight</h2>
            <p>Ringkasan informasi bisnis GOLDIES</p>

            <div class="insight-grid">

                <div class="insight-card">
                    <p>Total Produk</p>
                    <h3 id="totalProduk">0</h3>
                </div>

                <div class="insight-card">
                    <p>Total Stok</p>
                    <h3 id="totalStok">0</h3>
                </div>

                <div class="insight-card">
                    <p>Total Pesanan</p>
                    <h3 id="totalPesanan">0</h3>
                </div>

                <div class="insight-card">
                    <p>Total Pendapatan</p>
                    <h3 id="totalPendapatan">Rp0</h3>
                </div>

                <div class="insight-card">
                    <p>Pesanan Menunggu</p>
                    <h3 id="pesananMenunggu">0</h3>
                </div>

                <div class="insight-card">
                    <p>Pesanan Selesai</p>
                    <h3 id="pesananSelesai">0</h3>
                </div>

                <div class="insight-card">
                    <p>Produk Terlaris</p>
                    <h3 id="produkTerlaris">Belum ada penjualan selesai</h3>
                </div>

            </div>
        </section>
        <section class="business-insight">
    <h2>Pengelolaan Pesanan</h2>
    <p>Daftar pesanan pelanggan GOLDIES</p>

    <div id="daftarPesanan">
        Memuat data pesanan...
    </div>
</section>
    </main>

    <script src="admin.js"></script>
</body>
</html>
