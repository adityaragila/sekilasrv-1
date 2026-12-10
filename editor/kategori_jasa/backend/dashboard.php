<?php

// memulai session editor
session_start();

// memeriksa status login editor
if (!isset($_SESSION['editor']) || !isset($_SESSION['id_editor'])) {
    header('Location: ../../auth/backend/login.php');
    exit;
}

// menghubungkan database
require_once '../../../database/db_koneksi.php';

// membuat token csrf
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// memproses reset kunjungan kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_kunjungan'])) {

    // mengambil data reset
    $idReset = filter_input(INPUT_POST, 'id_kategori_jasa', FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';

    // memeriksa token dan id kategori
    if (
        !hash_equals($_SESSION['csrf_token'], $token) ||
        !$idReset ||
        $idReset < 1
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    // mereset jumlah kunjungan kategori yang dipilih
    $queryReset = $pdo->prepare("
        update statistik_kategori_jasa
        set jumlah_kunjungan = 0
        where id_kategori_jasa = :id
    ");

    $queryReset->execute([
        'id' => $idReset
    ]);

    // kembali ke halaman dan membuka pop-up statistik
    header('Location: dashboard.php?statistik=1');
    exit;
}

// mengambil id kategori dari url
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// menentukan mode halaman
$modeEdit = false;
$kategoriEdit = null;

// memeriksa apakah halaman sedang dalam mode edit
if ($id !== null) {

    if (!$id || $id < 1) {
        header('Location: dashboard.php');
        exit;
    }

    // mengambil data kategori yang akan diedit
    $queryEdit = $pdo->prepare("
        select id_kategori_jasa, nama_kategori
        from kategori_jasa
        where id_kategori_jasa = :id
    ");

    $queryEdit->execute([
        'id' => $id
    ]);

    $kategoriEdit = $queryEdit->fetch(PDO::FETCH_ASSOC);

    // mengarahkan kembali jika kategori tidak ditemukan
    if (!$kategoriEdit) {
        header('Location: dashboard.php');
        exit;
    }

    $modeEdit = true;
}

// mengambil seluruh daftar kategori beserta jumlah kunjungan
$query = $pdo->query("
    select
        kj.id_kategori_jasa,
        kj.nama_kategori,
        coalesce(skj.jumlah_kunjungan, 0) as jumlah_kunjungan
    from kategori_jasa kj
    left join statistik_kategori_jasa skj
        on kj.id_kategori_jasa = skj.id_kategori_jasa
    order by kj.id_kategori_jasa asc
");

$daftarKategori = $query->fetchAll(PDO::FETCH_ASSOC);

// mengamankan output html
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <!-- pengaturan dasar halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Kategori Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="../frontend/dashboard.css">
    <!-- logo, tema dark/light -->
    <link rel="icon" type="image/svg+xml" href="../../../assets/logo/logo-mark.svg">
    <link rel="stylesheet" href="../../../assets/tema/tema.css">
    <script src="../../../assets/tema/tema.js"></script>

</head>

<body>

    <!-- container utama halaman -->
    <div class="page-container">

        <!-- satu kartu utama pengelolaan kategori jasa -->
        <div class="content-container">

            <!-- sidebar pengelolaan kategori jasa -->
            <aside class="management-sidebar">

                <div class="sidebar-header">

                    <h1 class="title">Kelola Kategori Jasa</h1>

                </div>

                <!-- bagian form kategori jasa -->
                <div class="management-layout">

                    <div class="management-left">

                        <?php if ($modeEdit): ?>

                            <!-- form edit kategori jasa -->
                            <form action="proses_edit.php" method="POST">

                                <input
                                    type="hidden"
                                    name="id_kategori_jasa"
                                    value="<?= (int) $kategoriEdit['id_kategori_jasa'] ?>"
                                >

                                <div class="management-form">

                                    <input
                                        type="text"
                                        id="nama_kategori"
                                        name="nama_kategori"
                                        value="<?= e($kategoriEdit['nama_kategori']) ?>"
                                        maxlength="100"
                                        required
                                    >

                                    <!-- tombol batal edit -->
                                    <a href="dashboard.php" class="cancel-edit-btn">
                                        Batal Edit
                                    </a>

                                </div>

                                <!-- tombol simpan perubahan -->
                                <button type="submit" class="submit-btn">
                                    Simpan Perubahan
                                </button>

                            </form>

                        <?php else: ?>

                            <!-- form tambah kategori jasa -->
                            <form action="proses_tambah.php" method="POST">

                                <div class="management-form">

                                    <input
                                        type="text"
                                        id="nama_kategori"
                                        name="nama_kategori"
                                        placeholder="Tambah kategori jasa"
                                        maxlength="100"
                                        required
                                    >

                                </div>

                                <!-- tombol tambah -->
                                <button type="submit" class="submit-btn">
                                    Tambah
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- tombol navigasi -->
                <div class="management-right">

                    <a
                        href="../../../customer/backend/kategori_jasa.php"
                        class="back-btn"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Cek Halaman Customer
                    </a>

                    <button
                        type="button"
                        class="statistics-btn"
                        id="openStatistics"
                    >
                        Lihat Statistik Kunjungan
                    </button>

                </div>

            </aside>

            <!-- bagian utama daftar kategori jasa -->
            <main class="main-content">

                <div class="category-card">

                    <!-- menampilkan daftar kategori jasa -->
                    <div class="category-list" id="categoryList">

                        <!-- judul dan pencarian kategori jasa -->
                        <div class="category-list-header">

                            <h2>Daftar Kategori Jasa</h2>

                            <div class="search-container">

                                <input
                                    type="text"
                                    id="searchKategori"
                                    class="search-input"
                                    placeholder="🔍 Cari kategori jasa"
                                    autocomplete="off"
                                >

                            </div>

                            <!-- pesan jika pencarian tidak menemukan kategori -->
                            <p class="empty-message search-empty" id="searchEmpty" hidden>
                                Kategori jasa tidak ditemukan
                            </p>

                        </div>

                        <?php if (!empty($daftarKategori)): ?>

                            <div class="category-items" id="categoryItems">

                                <?php $nomor = 1; ?>

                                <?php foreach ($daftarKategori as $kategori): ?>

                                    <!-- kartu kategori jasa -->
                                    <div
                                        class="category-item"
                                        data-nomor="<?= $nomor ?>"
                                    >

                                        <!-- informasi kategori jasa -->
                                        <div class="category-info">

                                            <span class="category-number">
                                                <?= $nomor ?>.
                                            </span>

                                            <p class="category-name">
                                                <?= e($kategori['nama_kategori']) ?>
                                            </p>

                                        </div>

                                        <!-- tombol pengelolaan kategori jasa -->
                                        <div class="category-actions">

                                            <a
                                                href="../../detail_jasa/backend/dashboard.php?id_kategori_jasa=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                class="manage-btn"
                                            >
                                                Kelola Jasa
                                            </a>

                                            <a
                                                href="dashboard.php?id=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                class="edit-btn"
                                            >
                                                Edit
                                            </a>

                                            <!-- form hapus kategori jasa -->
                                            <form
                                                action="proses_hapus.php"
                                                method="POST"
                                                onsubmit="return confirm('Apakah anda ingin menghapus kategori ini?')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id_kategori_jasa"
                                                    value="<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="delete-btn"
                                                >
                                                    Hapus
                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                    <?php $nomor++; ?>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <!-- pesan ketika belum ada kategori jasa -->
                            <p class="empty-message">
                                Belum ada kategori jasa yang tersedia.
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            </main>

        </div>

    </div>

    <!-- pop-up statistik kunjungan kategori jasa -->
    <dialog class="statistics-modal" id="statisticsModal">

        <!-- tombol tutup pop-up -->
        <button
            type="button"
            class="statistics-close"
            id="closeStatistics"
            aria-label="Tutup statistik"
        >
            &times;
        </button>

        <div class="statistics-header">

            <h2>Statistik Kunjungan</h2>

        </div>

        <div class="statistics-content">

            <?php if (!empty($daftarKategori)): ?>

                <!-- pilihan pengurutan statistik -->
                <div class="statistics-sort">

                    <select id="sortStatistics">

                        <option value="default">Default</option>
                        <option value="highest">Kunjungan Terbanyak</option>
                        <option value="lowest">Kunjungan Terdikit</option>

                    </select>

                </div>

                <div class="statistics-list" id="statisticsList">

                    <?php $nomorStatistik = 0; ?>

                    <?php foreach ($daftarKategori as $kategori): ?>

                        <!-- informasi kunjungan setiap kategori -->
                        <div
                            class="statistics-item"
                            data-jumlah="<?= (int) $kategori['jumlah_kunjungan'] ?>"
                            data-urutan="<?= $nomorStatistik ?>"
                        >

                            <div class="statistics-info">

                                <p class="statistics-name">
                                    <?= e($kategori['nama_kategori']) ?>
                                </p>

                                <span class="statistics-count">
                                    <?= (int) $kategori['jumlah_kunjungan'] ?> kunjungan
                                </span>

                            </div>

                            <!-- form reset kunjungan kategori -->
                            <form
                                action="dashboard.php"
                                method="POST"
                                class="reset-statistics-form"
                                onsubmit="return confirm('Apakah anda ingin mereset statistik kunjungan ini?')"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($_SESSION['csrf_token']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id_kategori_jasa"
                                    value="<?= (int) $kategori['id_kategori_jasa'] ?>"
                                >

                                <button
                                    type="submit"
                                    name="reset_kunjungan"
                                    value="1"
                                    class="reset-statistics-btn"
                                >
                                    Reset Kunjungan
                                </button>

                            </form>

                        </div>

                        <?php $nomorStatistik++; ?>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <!-- pesan jika belum ada kategori -->
                <p class="statistics-empty">
                    Belum ada statistik kunjungan.
                </p>

            <?php endif; ?>

        </div>

    </dialog>

    <!-- fitur pencarian dan pop-up statistik -->
    <script>

        // mengambil elemen halaman
        const searchKategori = document.getElementById('searchKategori');
        const categoryItems = document.getElementById('categoryItems');
        const searchEmpty = document.getElementById('searchEmpty');
        const contentContainer = document.querySelector('.content-container');

        // menjalankan pencarian kategori
        if (searchKategori && categoryItems && searchEmpty && contentContainer) {

            searchKategori.addEventListener('input', function () {

                // menyimpan posisi halaman sebelum hasil pencarian berubah
                const posisiSebelum = contentContainer.getBoundingClientRect().top;

                // mengambil kata kunci pencarian
                const kataKunci = this.value.toLowerCase().trim();

                // mengambil seluruh item kategori
                const daftarItem = categoryItems.querySelectorAll('.category-item');

                // menentukan jumlah kategori yang ditemukan
                let jumlahDitemukan = 0;

                // memeriksa setiap kategori
                daftarItem.forEach(function (item) {

                    // mengambil nomor urutan kategori
                    const nomorKategori = item.dataset.nomor;

                    // mengambil nama kategori
                    const namaKategori = item
                        .querySelector('.category-name')
                        .textContent
                        .toLowerCase()
                        .trim();

                    // mencocokkan nomor atau nama kategori
                    const cocokNomor = nomorKategori === kataKunci;
                    const cocokNama = namaKategori.includes(kataKunci);

                    // menampilkan kategori yang sesuai
                    if (cocokNomor || cocokNama) {

                        item.style.display = '';
                        jumlahDitemukan++;

                    } else {

                        item.style.display = 'none';

                    }

                });

                // menampilkan atau menyembunyikan daftar kategori
                categoryItems.style.display = jumlahDitemukan > 0 ? 'flex' : 'none';

                // menampilkan pesan jika kategori tidak ditemukan
                searchEmpty.hidden = jumlahDitemukan > 0;

                // mempertahankan posisi halaman setelah pencarian
                requestAnimationFrame(function () {

                    const posisiSekarang = contentContainer.getBoundingClientRect().top;
                    const selisihPosisi = posisiSebelum - posisiSekarang;

                    // mengambil posisi transformasi sebelumnya
                    const transformSebelumnya = new DOMMatrixReadOnly(
                        getComputedStyle(contentContainer).transform
                    ).m42;

                    // menyesuaikan posisi tanpa mengubah tinggi elemen
                    contentContainer.style.transform =
                        `translateY(${transformSebelumnya + selisihPosisi}px)`;

                });

            });

        }

        // mengambil elemen pop-up statistik
        const statisticsModal = document.getElementById('statisticsModal');
        const openStatistics = document.getElementById('openStatistics');
        const closeStatistics = document.getElementById('closeStatistics');

        // membuka pop-up statistik
        if (openStatistics && statisticsModal) {

            openStatistics.addEventListener('click', function () {
                statisticsModal.showModal();
            });

        }

        // menutup pop-up melalui tombol x
        if (closeStatistics && statisticsModal) {

            closeStatistics.addEventListener('click', function () {
                statisticsModal.close();
            });

        }

        // mencegah pop-up tertutup melalui tombol esc
        if (statisticsModal) {

            statisticsModal.addEventListener('cancel', function (event) {
                event.preventDefault();
            });

        }

        // mengambil elemen pengurutan statistik
        const sortStatistics = document.getElementById('sortStatistics');
        const statisticsList = document.getElementById('statisticsList');

        // menjalankan pengurutan statistik
        if (sortStatistics && statisticsList) {

            sortStatistics.addEventListener('change', function () {

                // mengambil seluruh item statistik
                const daftarStatistik = Array.from(
                    statisticsList.querySelectorAll('.statistics-item')
                );

                // mengambil pilihan pengurutan
                const pilihan = this.value;

                // mengurutkan statistik sesuai pilihan
                daftarStatistik.sort(function (a, b) {

                    const jumlahA = Number(a.dataset.jumlah);
                    const jumlahB = Number(b.dataset.jumlah);

                    const urutanA = Number(a.dataset.urutan);
                    const urutanB = Number(b.dataset.urutan);

                    if (pilihan === 'highest') {
                        return jumlahB - jumlahA || urutanA - urutanB;
                    }

                    if (pilihan === 'lowest') {
                        return jumlahA - jumlahB || urutanA - urutanB;
                    }

                    return urutanA - urutanB;

                });

                // menampilkan kembali item sesuai urutan baru
                daftarStatistik.forEach(function (item) {
                    statisticsList.appendChild(item);
                });

            });

        }

        // membuka kembali pop-up setelah reset kunjungan
        const parameterUrl = new URLSearchParams(window.location.search);

        if (parameterUrl.get('statistik') === '1' && statisticsModal) {

            statisticsModal.showModal();

            // membersihkan parameter url
            window.history.replaceState({}, document.title, window.location.pathname);

        }

    </script>

</body>

</html>