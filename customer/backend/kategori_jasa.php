<?php

// menghubungkan halaman dengan database
require_once '../../database/db_koneksi.php';

// mengambil data kategori jasa beserta jumlah kunjungan
try {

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

    $kategori_jasa = $query->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $kategori_jasa = [];
    $error = true;

}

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

    <title>Kategori Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="../frontend/kategori_jasa.css">
    <!-- logo, tema dark/light -->
    <link rel="icon" type="image/svg+xml" href="../../assets/logo/logo-mark.svg">
    <link rel="stylesheet" href="../../assets/tema/tema.css">
    <script src="../../assets/tema/tema.js"></script>

</head>

<body>

    <!-- container utama halaman -->
    <main class="page-container">

        <!-- container konten -->
        <section class="content-container">

            <?php if (!isset($error) && !empty($kategori_jasa)): ?>

                <!-- tombol statistik di luar kotak daftar -->
                <div class="statistics-button-container">

                    <button
                        type="button"
                        class="statistics-btn"
                        id="openStatistics"
                    >
                        Lihat Statistik Kunjungan
                    </button>

                </div>

            <?php endif; ?>

            <!-- kotak daftar kategori jasa -->
            <section class="category-card">

                <!-- bagian judul kartu -->
                <div class="card-header">

                    <h1 class="title">Daftar Kategori Jasa</h1>

                </div>

                <?php if (!isset($error)): ?>

                    <?php if (!empty($kategori_jasa)): ?>

                        <!-- daftar kategori jasa -->
                        <div class="category-list">

                            <!-- bagian pencarian kategori -->
                            <div class="category-list-header">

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

                            <!-- daftar kategori -->
                            <div class="category-items" id="categoryItems">

                                <?php $nomor = 1; ?>

                                <?php foreach ($kategori_jasa as $kategori): ?>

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

                                            <h2 class="category-name">
                                                <?= e($kategori['nama_kategori']) ?>
                                            </h2>

                                        </div>

                                        <!-- tombol menuju detail jasa -->
                                        <div class="category-actions">

                                            <a
                                                href="detail_jasa.php?id_kategori_jasa=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                                class="detail-btn"
                                            >
                                                Lihat Katalog Jasa
                                            </a>

                                        </div>

                                    </div>

                                    <?php $nomor++; ?>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php else: ?>

                        <!-- pesan ketika belum ada kategori jasa -->
                        <div class="message empty-message">
                            Belum ada kategori jasa yang tersedia.
                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <!-- pesan jika terjadi kesalahan database -->
                    <div class="message empty-message">
                        Terjadi kesalahan saat mengambil data kategori jasa.
                    </div>

                <?php endif; ?>

            </section>

        </section>

    </main>

    <?php if (!isset($error) && !empty($kategori_jasa)): ?>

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

                <!-- pilihan pengurutan statistik -->
                <div class="statistics-sort">

                    <select id="sortStatistics">

                        <option value="default">Default</option>
                        <option value="highest">Kunjungan Terbanyak</option>
                        <option value="lowest">Kunjungan Terdikit</option>

                    </select>

                </div>

                <!-- daftar statistik -->
                <div class="statistics-list" id="statisticsList">

                    <?php $nomorStatistik = 0; ?>

                    <?php foreach ($kategori_jasa as $kategori): ?>

                        <!-- informasi kunjungan setiap kategori -->
                        <div
                            class="statistics-item"
                            data-kunjungan="<?= (int) $kategori['jumlah_kunjungan'] ?>"
                            data-urutan="<?= $nomorStatistik ?>"
                        >

                            <div class="statistics-info">

                                <p class="statistics-name">
                                    <?= e($kategori['nama_kategori']) ?>
                                </p>

                                <span class="statistics-count">
                                    <?= number_format((int) $kategori['jumlah_kunjungan'], 0, ',', '.') ?>
                                    kunjungan
                                </span>

                            </div>

                        </div>

                        <?php $nomorStatistik++; ?>

                    <?php endforeach; ?>

                </div>

            </div>

        </dialog>

    <?php endif; ?>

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

                    // mengambil nomor kategori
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

                    const jumlahA = Number(a.dataset.kunjungan);
                    const jumlahB = Number(b.dataset.kunjungan);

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

    </script>

</body>

</html>