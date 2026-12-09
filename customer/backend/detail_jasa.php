<?php

// menghubungkan database
require_once '../../database/db_koneksi.php';

// fungsi untuk mengamankan output
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

// mengambil id kategori dari url
$id_kategori_jasa = filter_input(
    INPUT_GET,
    'id_kategori_jasa',
    FILTER_VALIDATE_INT
);

// memvalidasi id kategori
if (!$id_kategori_jasa || $id_kategori_jasa <= 0) {
    die('Kategori jasa tidak valid.');
}

// mengambil data kategori
$stmt = $pdo->prepare("
    select id_kategori_jasa, nama_kategori
    from kategori_jasa
    where id_kategori_jasa = ?
");

$stmt->execute([$id_kategori_jasa]);
$kategori = $stmt->fetch(PDO::FETCH_ASSOC);

// memeriksa keberadaan kategori
if (!$kategori) {
    die('Kategori jasa tidak ditemukan.');
}

// menambah jumlah kunjungan kategori
$stmt = $pdo->prepare("
    select tambah_kunjungan(?)
");

$stmt->execute([$id_kategori_jasa]);

// mengambil nomor whatsapp dan username instagram editor
$stmt = $pdo->query("
    select no_wa, username_ig
    from editor
    order by id_editor desc
    limit 1
");

$editor = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// mengubah nomor whatsapp ke format link
$nomor_wa_link = preg_replace('/\D+/', '', $editor['no_wa'] ?? '');

if (str_starts_with($nomor_wa_link, '0')) {
    $nomor_wa_link = '62' . substr($nomor_wa_link, 1);
} elseif (str_starts_with($nomor_wa_link, '8')) {
    $nomor_wa_link = '62' . $nomor_wa_link;
}

// menyiapkan username instagram untuk link
$username_ig = ltrim(trim($editor['username_ig'] ?? ''), '@');

// mengambil data jasa berdasarkan kategori
$stmt = $pdo->prepare("
    select
        id_detail_jasa,
        nama_jasa,
        deskripsi_jasa,
        harga_jasa,
        estimasi_pengerjaan,
        gambar_portofolio
    from detail_jasa
    where id_kategori_jasa = ?
    order by id_detail_jasa desc
");

$stmt->execute([$id_kategori_jasa]);
$data_jasa = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- pengaturan halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Informasi Detail Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="../frontend/detail_jasa.css">

</head>

<body>

    <!-- container utama -->
    <div class="container">

        <!-- layout halaman detail jasa -->
        <div class="dashboard-layout">

            <!-- panel informasi halaman -->
            <aside class="action-header">

                <!-- informasi judul dan kategori jasa -->
                <div class="page-header">

                    <h1>Detail Jasa</h1>

                    <p>
                        Kategori: <?= e($kategori['nama_kategori']) ?>
                    </p>

                </div>

                <!-- kelompok tombol di sebelah kanan -->
                <div class="action-buttons">

                    <!-- tombol kembali ke kategori jasa -->
                    <a href="kategori_jasa.php" class="back-btn">
                        Kategori Jasa
                    </a>

                    <?php if (!empty($nomor_wa_link)): ?>

                        <!-- tombol whatsapp editor -->
                        <a
                            href="https://wa.me/<?= e($nomor_wa_link) ?>"
                            class="whatsapp-btn"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Chat Editor Via WhatsApp
                        </a>

                    <?php endif; ?>

                    <?php if (!empty($username_ig)): ?>

                        <!-- tombol instagram editor -->
                        <a
                            href="https://www.instagram.com/<?= e(rawurlencode($username_ig)) ?>/"
                            class="instagram-btn"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Kunjungi Instagram Editor
                        </a>

                    <?php endif; ?>

                </div>

            </aside>

            <!-- bagian utama daftar jasa -->
            <main class="portfolio-content">

                <!-- kolom pencarian jasa -->
                <div class="search-row">

                    <input
                        type="text"
                        id="search-input"
                        class="search-input"
                        placeholder="🔍 Cari nama jasa"
                        autocomplete="off"
                    >

                </div>

                <?php if (empty($data_jasa)): ?>

                    <!-- pesan jika belum ada jasa -->
                    <div class="empty-message" id="empty-message">

                        <h3>Belum ada detail jasa yang tersedia.</h3>

                    </div>

                <?php else: ?>

                    <!-- pesan jika jasa tidak ditemukan -->
                    <div
                        class="empty-message"
                        id="search-empty"
                        style="display: none;"
                    >

                        <h3>Jasa tidak ditemukan</h3>

                    </div>

                    <!-- daftar seluruh kartu jasa -->
                    <div class="service-list" id="service-list">

                        <?php foreach ($data_jasa as $jasa): ?>

                            <!-- kartu informasi detail jasa -->
                            <div
                                class="service-card"
                                data-nama="<?= e($jasa['nama_jasa']) ?>"
                            >

                                <!-- gambar portofolio jasa -->
                                <div class="portfolio-section">

                                    <?php if (!empty($jasa['gambar_portofolio'])): ?>

                                        <div class="portfolio-list">

                                            <img
                                                src="../../<?= e($jasa['gambar_portofolio']) ?>"
                                                alt="Portofolio <?= e($jasa['nama_jasa']) ?>"
                                                onclick="bukaGambar(this.src)"
                                            >

                                        </div>

                                    <?php else: ?>

                                        <p>Belum ada gambar portofolio.</p>

                                    <?php endif; ?>

                                </div>

                                <!-- menampilkan nama jasa -->
                                <div class="service-header">

                                    <h3><?= e($jasa['nama_jasa']) ?></h3>

                                </div>

                                <!-- menampilkan informasi detail jasa -->
                                <div class="service-info">

                                    <?php if (!empty(trim($jasa['deskripsi_jasa'] ?? ''))): ?>

                                        <p>

                                            <!-- tombol untuk membuka deskripsi jasa -->
                                            <button
                                                type="button"
                                                class="read-more-btn"
                                                data-deskripsi="<?= e($jasa['deskripsi_jasa']) ?>"
                                                onclick="bukaDeskripsi(this)"
                                            >
                                                Lihat Deskripsi Jasa
                                            </button>

                                        </p>

                                    <?php endif; ?>

                                    <!-- menampilkan harga jasa -->
                                    <p>

                                        <strong>Harga Jasa:</strong><br>

                                        Rp <?= number_format(
                                            (float) $jasa['harga_jasa'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>

                                    </p>

                                    <!-- menampilkan estimasi pengerjaan -->
                                    <p>

                                        <strong>Estimasi Pengerjaan:</strong><br>

                                        <?= e($jasa['estimasi_pengerjaan']) ?> hari

                                    </p>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </main>

        </div>

    </div>

    <!-- popup untuk menampilkan deskripsi jasa secara lengkap -->
    <div class="description-modal" id="description-modal">

        <!-- pembungkus kotak deskripsi dan tombol tutup -->
        <div class="description-modal-wrapper">

            <!-- kotak isi deskripsi -->
            <div class="description-modal-content">

                <!-- judul popup deskripsi -->
                <h2 class="description-modal-title">
                    Deskripsi Jasa
                </h2>

                <!-- tempat menampilkan deskripsi lengkap -->
                <div
                    class="description-modal-body"
                    id="deskripsi-lengkap"
                ></div>

            </div>

            <!-- tombol untuk menutup popup deskripsi -->
            <button
                type="button"
                class="description-modal-close"
                onclick="tutupDeskripsi()"
                aria-label="Tutup deskripsi"
            >
                &times;
            </button>

        </div>

    </div>

    <!-- lightbox untuk memperbesar gambar -->
    <div class="lightbox" id="lightbox">

        <!-- pembungkus gambar dan tombol tutup -->
        <div class="lightbox-wrapper">

            <!-- gambar preview -->
            <div class="lightbox-content">

                <img
                    src=""
                    alt="Preview gambar portofolio"
                    id="gambar-besar"
                >

            </div>

            <!-- tombol untuk menutup gambar -->
            <button
                type="button"
                class="lightbox-close"
                onclick="tutupGambar()"
                aria-label="Tutup preview gambar"
            >
                &times;
            </button>

        </div>

    </div>

    <!-- fitur pencarian jasa, popup deskripsi, dan lightbox -->
    <script>

        // mengambil elemen yang digunakan untuk pencarian
        const searchInput = document.getElementById('search-input');
        const serviceCards = document.querySelectorAll('.service-card');
        const searchEmpty = document.getElementById('search-empty');
        const serviceList = document.getElementById('service-list');

        // menjalankan fitur pencarian jasa
        if (searchInput && serviceList && searchEmpty) {

            searchInput.addEventListener('input', function () {

                // mengambil kata kunci pencarian
                const kataKunci = this.value.toLowerCase().trim();

                // menghitung jumlah jasa yang ditemukan
                let jumlahDitemukan = 0;

                // memeriksa nama setiap jasa
                serviceCards.forEach(function (card) {

                    const namaJasa = card.dataset.nama.toLowerCase();

                    if (namaJasa.includes(kataKunci)) {

                        // menampilkan kartu jasa yang sesuai
                        card.style.display = 'flex';

                        jumlahDitemukan++;

                    } else {

                        // menyembunyikan kartu jasa yang tidak sesuai
                        card.style.display = 'none';

                    }

                });

                // menampilkan pesan jika jasa tidak ditemukan
                if (jumlahDitemukan === 0) {

                    serviceList.style.visibility = 'hidden';
                    searchEmpty.style.display = 'block';

                } else {

                    serviceList.style.visibility = 'visible';
                    searchEmpty.style.display = 'none';

                }

            });

        }

        // mengambil elemen popup deskripsi
        const descriptionModal = document.getElementById('description-modal');
        const deskripsiLengkap = document.getElementById('deskripsi-lengkap');

        // menampilkan popup deskripsi jasa
        function bukaDeskripsi(tombol) {

            // mengambil isi deskripsi dari tombol
            const deskripsi = tombol.dataset.deskripsi;

            // menampilkan deskripsi lengkap
            deskripsiLengkap.textContent = deskripsi;

            // menampilkan popup deskripsi
            descriptionModal.style.display = 'flex';

            // mencegah halaman bergulir
            document.body.style.overflow = 'hidden';

        }

        // menutup popup deskripsi
        function tutupDeskripsi() {

            descriptionModal.style.display = 'none';

            // mengaktifkan kembali halaman
            document.body.style.overflow = '';

            // mengosongkan isi deskripsi popup
            deskripsiLengkap.textContent = '';

        }

        // mengambil elemen lightbox dan gambar
        const lightbox = document.getElementById('lightbox');
        const gambarBesar = document.getElementById('gambar-besar');

        // menampilkan gambar dalam ukuran besar
        function bukaGambar(sumber) {

            gambarBesar.src = sumber;
            lightbox.style.display = 'flex';

            // mencegah halaman bergulir
            document.body.style.overflow = 'hidden';

        }

        // menutup tampilan gambar yang diperbesar
        function tutupGambar() {

            lightbox.style.display = 'none';
            gambarBesar.removeAttribute('src');

            // mengaktifkan kembali halaman
            document.body.style.overflow = '';

        }

        // menutup popup atau lightbox menggunakan tombol escape
        document.addEventListener('keydown', function (event) {

            if (event.key === 'Escape') {

                // memeriksa apakah popup deskripsi sedang terbuka
                if (descriptionModal.style.display === 'flex') {

                    tutupDeskripsi();

                }

                // memeriksa apakah lightbox sedang terbuka
                else if (lightbox.style.display === 'flex') {

                    tutupGambar();

                }

            }

        });

    </script>

</body>

</html>