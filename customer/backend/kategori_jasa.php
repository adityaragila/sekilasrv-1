<?php

// menghubungkan halaman dengan database
require_once '../../database/db_koneksi.php';

// mengambil data kategori jasa dari database
try {

    $query = $pdo->query("
        select id_kategori_jasa, nama_kategori
        from kategori_jasa
        order by id_kategori_jasa asc
    ");

    $kategori_jasa = $query->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $kategori_jasa = [];
    $error = true;

}

// mengamankan data sebelum ditampilkan ke halaman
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

    <title>Informasi Kategori Jasa</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="../frontend/kategori_jasa.css">

</head>

<body>

    <!-- container utama halaman -->
    <main class="page-container">

        <!-- container konten -->
        <section class="content-container">

            <!-- kartu daftar kategori jasa -->
            <div class="category-card">

                <!-- bagian judul kartu -->
                <div class="card-header">

                    <h1 class="title">Daftar Kategori Jasa</h1>

                </div>

                <!-- menampilkan daftar kategori jika tidak terjadi kesalahan -->
                <?php if (!isset($error)): ?>

                    <?php if (!empty($kategori_jasa)): ?>

                        <!-- daftar kategori jasa -->
                        <div class="category-list" id="categoryList">

                            <!-- bagian pencarian kategori jasa -->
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

                            <div class="category-items" id="categoryItems">

                                <?php $nomor = 1; ?>

                                <!-- menampilkan setiap kategori jasa -->
                                <?php foreach ($kategori_jasa as $kategori): ?>

                                    <div
                                        class="category-item"
                                        data-nomor="<?= $nomor ?>"
                                    >

                                        <!-- informasi kategori -->
                                        <div class="category-info">

                                            <span class="category-number">
                                                <?= $nomor ?>.
                                            </span>

                                            <h2 class="category-name">
                                                <?= e($kategori['nama_kategori']) ?>
                                            </h2>

                                        </div>

                                        <!-- tombol menuju halaman detail jasa -->
                                        <a
                                            href="detail_jasa.php?id_kategori_jasa=<?= (int) $kategori['id_kategori_jasa'] ?>"
                                            class="detail-btn"
                                        >
                                            Lihat Detail Jasa
                                        </a>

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

            </div>

        </section>

    </main>

    <!-- fitur pencarian kategori berdasarkan nama dan nomor urut -->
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

    </script>

</body>

</html>