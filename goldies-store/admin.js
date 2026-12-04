
async function loadBusinessInsight() {
    try {
        // Mengambil ringkasan produk
        const responseProduk = await fetch('api.php?aksi=ringkasan');
        const hasilProduk = await responseProduk.json();

        if (hasilProduk.status) {
            document.getElementById('totalProduk').textContent =
                hasilProduk.data.total_produk;

            document.getElementById('totalStok').textContent =
                hasilProduk.data.total_stok;
        }

        // Mengambil statistik pesanan
        const responsePesanan = await fetch('api.php?aksi=statistik_pesanan');
        const hasilPesanan = await responsePesanan.json();

        if (hasilPesanan.status) {
            document.getElementById('totalPesanan').textContent =
                hasilPesanan.data.total_pesanan;

            document.getElementById('totalPendapatan').textContent =
                'Rp' + Number(hasilPesanan.data.total_pendapatan)
                    .toLocaleString('id-ID');

            document.getElementById('pesananMenunggu').textContent =
                hasilPesanan.data.pesanan_menunggu;

            document.getElementById('pesananSelesai').textContent =
                hasilPesanan.data.pesanan_selesai;
        }

        // Mengambil analisis produk terlaris
        const responseTerlaris = await fetch('api.php?aksi=produk_terlaris');
        const hasilTerlaris = await responseTerlaris.json();

        const elemenTerlaris = document.getElementById('produkTerlaris');

        if (hasilTerlaris.status && hasilTerlaris.data.length > 0) {
            const produk = hasilTerlaris.data[0];

            elemenTerlaris.textContent =
                produk.nama_produk + ' (' + produk.total_terjual + ' terjual)';
        } else {
            elemenTerlaris.textContent = 'Belum ada penjualan selesai';
        }

    } catch (error) {
        console.error('Gagal memuat Business Insight:', error);
    }
}

// Menjalankan Business Insight
loadBusinessInsight();

// Mengambil daftar pesanan
async function loadDaftarPesanan() {
    try {
        const response = await fetch('api.php?aksi=pesanan');
        const hasil = await response.json();

        const container = document.getElementById('daftarPesanan');

        if (hasil.status && hasil.data.length > 0) {
            container.innerHTML = '';

            hasil.data.forEach(pesanan => {
    container.innerHTML += `
        <div class="insight-card">
            <h3>Pesanan #${pesanan.id}</h3>

            <div class="detail-pesanan">
                <p>
                    <span>Nama Pelanggan</span>
                    <strong>${pesanan.nama_pelanggan}</strong>
                </p>

                <p>
                    <span>Total Pembayaran</span>
                    <strong>Rp${Number(pesanan.total_harga).toLocaleString('id-ID')}</strong>
                </p>

                <p>
                    <span>Status Pesanan</span>
                    <strong>${pesanan.status_pesanan}</strong>
                </p>
            </div>

            <button onclick="lihatDetailPesanan(${pesanan.id})">
                Lihat Detail Produk
            </button>

            <div id="detailPesanan-${pesanan.id}"></div>
            ${pesanan.status_pesanan === 'Menunggu'
                ? `<button onclick="ubahStatus(${pesanan.id}, '${pesanan.status_pesanan}')">
                    Selesaikan Pesanan
                   </button>`
                : `<p class="status-selesai">Pesanan telah selesai</p>`
            }
        </div>
    `;
});

        } else {
            container.textContent = 'Belum ada pesanan.';
        }

    } catch (error) {
        console.error('Gagal memuat daftar pesanan:', error);
    }
}

// Menjalankan daftar pesanan
loadDaftarPesanan();

// Mengubah status pesanan
async function ubahStatus(id, statusSekarang) {
    const statusBaru = statusSekarang === 'Menunggu'
        ? 'Selesai'
        : 'Menunggu';

    const konfirmasi = confirm(
        `Ubah status pesanan #${id} menjadi ${statusBaru}?`
    );

    if (!konfirmasi) return;

    try {
        const response = await fetch('api.php?aksi=update_status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: id,
                status_pesanan: statusBaru
            })
        });

        const hasil = await response.json();

        if (hasil.status) {
            alert('Status pesanan berhasil diperbarui!');

            loadDaftarPesanan();
            loadBusinessInsight();
        } else {
            alert(hasil.pesan);
        }

    } catch (error) {
        console.error('Gagal mengubah status:', error);
        alert('Terjadi kesalahan saat mengubah status pesanan.');
    }
}
// Melihat detail produk dalam pesanan
async function lihatDetailPesanan(id) {
    try {
        const response = await fetch(
            `api.php?aksi=detail_pesanan&id=${id}`
        );

        const hasil = await response.json();

        const container = document.getElementById(
            `detailPesanan-${id}`
        );

        if (hasil.status) {
            const items = hasil.data.items;

            container.innerHTML = `
                <div class="detail-pesanan">
                    <h4>Rincian Produk</h4>

                    ${items.map(item => `
                        <p>
                            <strong>${item.nama_produk}</strong>
                            <span>Jumlah: ${item.jumlah}</span>
                            <span>Harga: Rp${Number(item.harga_satuan).toLocaleString('id-ID')}</span>
                            <span>Subtotal: Rp${Number(item.subtotal).toLocaleString('id-ID')}</span>
                        </p>
                    `).join('')}
                </div>
            `;
        } else {
            container.innerHTML = hasil.pesan;
        }

    } catch (error) {
        console.error(error);
        alert('Gagal mengambil detail pesanan');
    }
}