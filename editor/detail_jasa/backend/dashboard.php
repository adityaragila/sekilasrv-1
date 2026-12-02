<?php

// memulai session
session_start();

// memeriksa session editor
if (!isset($_SESSION['editor']) || !isset($_SESSION['id_editor'])) {
    header('Location: ../../auth/backend/login.php');
    exit;
}

// menghubungkan halaman dengan database
require_once '../../../database/koneksi.php';

// mengamankan data sebelum ditampilkan
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

// mengambil id editor dan id kategori jasa
$id_editor = $_SESSION['id_editor'];
$id_kategori_jasa = (int) ($_GET['id_kategori_jasa'] ?? 0);

// memeriksa validitas id kategori jasa
if ($id_kategori_jasa <= 0) {
    die('Kategori jasa tidak valid.');
}

// membuat token csrf jika belum tersedia
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// memproses perubahan data kontak editor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf_token = $_POST['csrf_token'] ?? '';

    // memeriksa validitas token keamanan
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        die('Token keamanan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';

    // memproses penyimpanan nomor whatsapp
    if ($aksi === 'whatsapp') {

        $no_wa = trim($_POST['no_wa'] ?? '');

        if (!preg_match('/^\+?[0-9]{8,15}$/', $no_wa)) {
            header("Location: dashboard.php?id_kategori_jasa=$id_kategori_jasa");
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE editor
            SET no_wa = ?
            WHERE id_editor = ?
        ");

        $stmt->execute([$no_wa, $id_editor]);

    // memproses penyimpanan username instagram
    } elseif ($aksi === 'instagram') {

        $username_ig = ltrim(trim($_POST['username_ig'] ?? ''), '@');

        if (!preg_match('/^[A-Za-z0-9._]{1,30}$/', $username_ig)) {
            header("Location: dashboard.php?id_kategori_jasa=$id_kategori_jasa");
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE editor
            SET username_ig = ?
            WHERE id_editor = ?
        ");

        $stmt->execute([$username_ig, $id_editor]);
    }

    // mengarahkan kembali ke dashboard setelah penyimpanan
    header("Location: dashboard.php?id_kategori_jasa=$id_kategori_jasa");
    exit;
}

// mengambil nama kategori jasa
$stmt = $pdo->prepare("
    SELECT nama_kategori
    FROM kategori_jasa
    WHERE id_kategori_jasa = ?
");

$stmt->execute([$id_kategori_jasa]);
$kategori = $stmt->fetch(PDO::FETCH_ASSOC);

// memeriksa keberadaan kategori jasa
if (!$kategori) {
    die('Kategori jasa tidak ditemukan.');
}

// mengambil nomor whatsapp dan username instagram editor
$stmt = $pdo->prepare("
    SELECT no_wa, username_ig
    FROM editor
    WHERE id_editor = ?
");

$stmt->execute([$id_editor]);
$editor = $stmt->fetch(PDO::FETCH_ASSOC);

// memeriksa keberadaan data editor
if (!$editor) {
    die('Data editor tidak ditemukan.');
}

// mengambil seluruh data jasa berdasarkan kategori dan editor
$stmt = $pdo->prepare("
    SELECT
        id_detail_jasa,
        id_kategori_jasa,
        id_editor,
        nama_jasa,
        deskripsi_jasa,
        harga_jasa,
        estimasi_pengerjaan,
        gambar_portofolio,
        tanggal_upload
    FROM detail_jasa
    WHERE id_kategori_jasa = ?
    AND id_editor = ?
    ORDER BY id_detail_jasa DESC
");

$stmt->execute([
    $id_kategori_jasa,
    $id_editor
]);

$data_jasa = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- pengaturan dasar halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Detail Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="../frontend/dashboard.css">

</head>

<body>

    <!-- container utama halaman -->
    <div class="container">

        <!-- pembungkus panel pengelolaan dan daftar jasa -->
        <div class="dashboard-layout">

            <!-- panel pengelolaan bagian atas -->
            <aside class="action-header">

                <!-- informasi halaman dan kategori jasa -->
                <div class="page-header">

                    <h1>Kelola Detail Jasa</h1>

                    <p>Kategori: <?= e($kategori['nama_kategori']) ?></p>

                </div>

                <!-- tombol untuk menambahkan jasa -->
                <a
                    href="tambah.php?id_kategori_jasa=<?= $id_kategori_jasa ?>"
                    class="add-btn"
                >
                    Tambah Jasa
                </a>

                <!-- form untuk menyimpan nomor whatsapp editor -->
                <form method="POST" class="whatsapp-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="aksi"
                        value="whatsapp"
                    >

                    <input
                        type="tel"
                        id="no_wa"
                        name="no_wa"
                        placeholder="Nomor WhatsApp Editor"
                        value="<?= e($editor['no_wa'] ?? '') ?>"
                        pattern="\+?[0-9]{8,15}"
                        maxlength="16"
                        required
                    >

                    <button type="submit" class="whatsapp-btn">
                        Simpan
                    </button>

                </form>

                <!-- form untuk menyimpan username instagram editor -->
                <form method="POST" class="instagram-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="aksi"
                        value="instagram"
                    >

                    <input
                        type="text"
                        id="username_ig"
                        name="username_ig"
                        placeholder="Username Instagram Editor"
                        value="<?= e($editor['username_ig'] ?? '') ?>"
                        maxlength="30"
                        required
                    >

                    <button type="submit" class="instagram-btn">
                        Simpan
                    </button>

                </form>

                <!-- tombol untuk melihat halaman customer -->
                <a
                    href="../../../customer/backend/detail_jasa.php?id_kategori_jasa=<?= $id_kategori_jasa ?>"
                    class="customer-btn"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Cek Halaman Customer
                </a>

                <!-- tombol untuk keluar dari akun editor -->
                <a
                    href="../../auth/backend/proses_logout.php"
                    class="logout-btn"
                    onclick="return confirm('Apakah anda ingin logout?')"
                >
                    Logout
                </a>

            </aside>

            <!-- bagian utama daftar jasa -->
            <main class="portfolio-content">

                <!-- kolom pencarian jasa -->
                <div class="search-row">

                    <input
                        type="text"
                        id="search-input"
                        class="search-input"
                        placeholder="🔍 Cari nama jasa yang ingin dikelola"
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
                        id="no-results"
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
                                                src="../../../<?= e($jasa['gambar_portofolio']) ?>"
                                                alt="Portofolio <?= e($jasa['nama_jasa']) ?>"
                                                class="preview-image"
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

                                    <p>

                                        <strong>Harga Jasa:</strong><br>

                                        Rp <?= number_format((float) $jasa['harga_jasa'], 0, ',', '.') ?>

                                    </p>

                                    <p>

                                        <strong>Estimasi Pengerjaan:</strong><br>

                                        <?= e($jasa['estimasi_pengerjaan']) ?> hari

                                    </p>

                                    <p>

                                        <strong>Tanggal Upload:</strong><br>

                                        <?= e(date('d-m-Y', strtotime($jasa['tanggal_upload']))) ?>

                                    </p>

                                </div>

                                <!-- tombol untuk mengedit dan menghapus jasa -->
                                <div class="service-actions">

                                    <a
                                        href="edit.php?id=<?= (int) $jasa['id_detail_jasa'] ?>&id_kategori_jasa=<?= $id_kategori_jasa ?>"
                                        class="edit-btn"
                                    >
                                        Edit
                                    </a>

                                    <!-- form untuk menghapus jasa -->
                                    <form
                                        action="proses_hapus.php"
                                        method="POST"
                                        onsubmit="return confirm('Apakah anda ingin menghapus jasa ini?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="id_detail_jasa"
                                            value="<?= (int) $jasa['id_detail_jasa'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_kategori_jasa"
                                            value="<?= $id_kategori_jasa ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <button type="submit" class="delete-btn">
                                            Hapus
                                        </button>

                                    </form>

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

    <!-- lightbox untuk menampilkan gambar dalam ukuran besar -->
    <div class="lightbox" id="lightbox">

        <!-- pembungkus gambar dan tombol tutup -->
        <div class="lightbox-wrapper">

            <!-- tempat menampilkan gambar yang diperbesar -->
            <div class="lightbox-content">

                <img
                    src=""
                    alt=""
                    id="gambar-besar"
                >

            </div>

            <!-- tombol untuk menutup lightbox -->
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
        const noResults = document.getElementById('no-results');
        const serviceList = document.getElementById('service-list');

        // menjalankan fitur pencarian jasa secara langsung
        if (searchInput && serviceList && noResults) {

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

                // menampilkan pesan jika tidak ada jasa yang ditemukan
                if (jumlahDitemukan === 0) {

                    serviceList.style.visibility = 'hidden';
                    noResults.style.display = 'block';

                } else {

                    serviceList.style.visibility = 'visible';
                    noResults.style.display = 'none';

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

        // menutup popup deskripsi melalui tombol x
        function tutupDeskripsi() {

            descriptionModal.style.display = 'none';

            // mengaktifkan kembali halaman agar bisa bergulir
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

            // mengaktifkan kembali halaman agar bisa bergulir
            document.body.style.overflow = '';

        }

        // menutup lightbox menggunakan tombol escape
        document.addEventListener('keydown', function(event) {

            if (event.key === 'Escape') {

                if (lightbox.style.display === 'flex') {
                    tutupGambar();
                }

            }

        });

    </script>

</body>

</html>