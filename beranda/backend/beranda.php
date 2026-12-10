<?php

// menghubungkan halaman dengan database
require_once '../../database/db_koneksi.php';

// mengamankan output html
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

// format harga ke rupiah
function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// data bawaan jika database bermasalah
$jasa_terbaru = [];
$kategori_populer = [];
$ringkasan = ['total_kategori' => 0, 'total_jasa' => 0, 'harga_termurah' => null];

try {

    // mengambil jasa terbaru untuk etalase portofolio
    $jasa_terbaru = $pdo->query("
        select
            dj.nama_jasa,
            dj.harga_jasa,
            dj.estimasi_pengerjaan,
            dj.gambar_portofolio,
            kj.id_kategori_jasa,
            kj.nama_kategori
        from detail_jasa dj
        join kategori_jasa kj
            on dj.id_kategori_jasa = kj.id_kategori_jasa
        order by dj.id_detail_jasa desc
        limit 4
    ")->fetchAll(PDO::FETCH_ASSOC);

    // mengambil kategori dengan kunjungan terbanyak
    $kategori_populer = $pdo->query("
        select
            kj.id_kategori_jasa,
            kj.nama_kategori,
            coalesce(skj.jumlah_kunjungan, 0) as jumlah_kunjungan,
            (
                select count(*)
                from detail_jasa dj
                where dj.id_kategori_jasa = kj.id_kategori_jasa
            ) as jumlah_jasa
        from kategori_jasa kj
        left join statistik_kategori_jasa skj
            on kj.id_kategori_jasa = skj.id_kategori_jasa
        order by jumlah_kunjungan desc, kj.id_kategori_jasa asc
        limit 6
    ")->fetchAll(PDO::FETCH_ASSOC);

    // mengambil ringkasan angka untuk bagian hero
    $ringkasan = $pdo->query("
        select
            (select count(*) from kategori_jasa) as total_kategori,
            (select count(*) from detail_jasa) as total_jasa,
            (select min(harga_jasa) from detail_jasa) as harga_termurah
    ")->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // halaman tetap tampil walau data gagal diambil
}

// tanggal edisi untuk kepala halaman
$tahun = date('Y');

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <!-- pengaturan halaman -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>sekilasrv - Katalog Jasa Desain</title>

    <!-- menghubungkan file css -->
    <link rel="stylesheet" href="../frontend/beranda.css">

    <!-- logo, tema dark/light -->
    <link rel="icon" type="image/svg+xml" href="../../assets/logo/logo-mark.svg">
    <link rel="stylesheet" href="../../assets/tema/tema.css">
    <script src="../../assets/tema/tema.js"></script>
</head>

<body>

    <div class="page">

        <!-- kepala halaman -->
        <header class="masthead">
            <a href="beranda.php" class="brand">
                <img src="../../assets/logo/logo-mark.svg" alt="" class="brand-mark">
                <span>sekilas<b>rv</b></span>
            </a>

            <nav class="nav">
                <a href="#karya">Karya</a>
                <a href="#kategori">Kategori</a>
                <a href="#cara-pesan">Cara pesan</a>
                <a href="../../editor/auth/backend/login.php" class="nav-editor">Masuk editor ↗</a>
            </nav>
        </header>

        <main>

            <!-- judul utama -->
            <section class="hero">

                <p class="kicker mono">Katalog jasa desain · Edisi <?= e($tahun) ?></p>

                <div class="hero-grid">
                    <h1 class="hero-title">
                        Lihat dulu,<br>
                        baru <em>pesan.</em>
                    </h1>

                    <div class="hero-side">
                        <p class="hero-desc">
                            Logo, poster, banner, kemasan, video. Tiap jasa ada
                            <strong>contoh hasil, harga, dan lama pengerjaannya</strong>,
                            jadi nggak beli kucing dalam karung.
                        </p>

                        <a href="../../customer/backend/kategori_jasa.php" class="btn-ink">
                            Lihat katalog jasa <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </div>

                <!-- angka ringkasan -->
                <dl class="facts">
                    <div>
                        <dt class="mono">Kategori</dt>
                        <dd><?= (int) $ringkasan['total_kategori'] ?></dd>
                    </div>
                    <div>
                        <dt class="mono">Jasa tersedia</dt>
                        <dd><?= (int) $ringkasan['total_jasa'] ?></dd>
                    </div>
                    <?php if (!empty($ringkasan['harga_termurah'])): ?>
                        <div class="fact-price">
                            <dt class="mono">Harga mulai</dt>
                            <dd>
                                <?= e(rupiah($ringkasan['harga_termurah'])) ?>
                                <!-- coretan lingkaran tangan -->
                                <svg class="scribble" viewBox="0 0 372 112" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M24 60C18 28 130 10 236 14c82 3 128 22 120 50-9 30-110 40-204 35C66 95 10 80 22 46 34 24 96 15 132 14" stroke="currentColor" stroke-width="3" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                                </svg>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>

            </section>

            <!-- karya terbaru -->
            <?php if (!empty($jasa_terbaru)): ?>
                <section class="section" id="karya">

                    <div class="section-head">
                        <h2>Karya terbaru</h2>
                        <a href="../../customer/backend/kategori_jasa.php" class="link mono">Semua jasa →</a>
                    </div>

                    <div class="works">
                        <?php foreach ($jasa_terbaru as $i => $jasa): ?>
                            <a
                                href="../../customer/backend/detail_jasa.php?id_kategori_jasa=<?= (int) $jasa['id_kategori_jasa'] ?>"
                                class="work"
                            >
                                <div class="work-image">
                                    <img src="../../<?= e($jasa['gambar_portofolio']) ?>" alt="Portofolio <?= e($jasa['nama_jasa']) ?>" loading="lazy">
                                </div>
                                <div class="work-cap">
                                    <span class="work-name"><?= e($jasa['nama_jasa']) ?></span>
                                    <span class="mono"><?= e($jasa['estimasi_pengerjaan']) ?></span>
                                </div>
                                <div class="work-meta">
                                    <span class="mono">No. <?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?> · <?= e($jasa['nama_kategori']) ?></span>
                                    <span class="work-price"><?= e(rupiah($jasa['harga_jasa'])) ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>

                </section>
            <?php endif; ?>

            <!-- daftar kategori seperti daftar isi -->
            <?php if (!empty($kategori_populer)): ?>
                <section class="section" id="kategori">

                    <div class="section-head">
                        <h2>Kategori</h2>
                        <span class="mono muted">Urut dari yang paling sering dilihat</span>
                    </div>

                    <ol class="toc">
                        <?php foreach ($kategori_populer as $i => $kategori): ?>
                            <li>
                                <a href="../../customer/backend/detail_jasa.php?id_kategori_jasa=<?= (int) $kategori['id_kategori_jasa'] ?>">
                                    <span class="toc-no mono"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="toc-name"><?= e($kategori['nama_kategori']) ?></span>
                                    <span class="toc-meta mono">
                                        <?= (int) $kategori['jumlah_jasa'] ?> jasa ·
                                        <?= number_format((int) $kategori['jumlah_kunjungan'], 0, ',', '.') ?> kali dilihat
                                    </span>
                                    <span class="toc-arrow" aria-hidden="true">→</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ol>

                </section>
            <?php endif; ?>

            <!-- langkah memesan -->
            <section class="section" id="cara-pesan">

                <div class="section-head">
                    <h2>Cara pesan</h2>
                </div>

                <ol class="steps">
                    <li>
                        <span class="mono step-no">01</span>
                        <h3>Pilih kategori</h3>
                        <p>Logo, poster, banner, kemasan, atau video, sesuai yang kamu butuh.</p>
                    </li>
                    <li>
                        <span class="mono step-no">02</span>
                        <h3>Bandingkan</h3>
                        <p>Lihat contoh hasil, harga, dan berapa lama pengerjaannya.</p>
                    </li>
                    <li>
                        <span class="mono step-no">03</span>
                        <h3>Chat editornya</h3>
                        <p>Hubungi lewat WhatsApp atau Instagram, lalu ngobrolin detailnya.</p>
                    </li>
                </ol>

            </section>

            <!-- pilihan peran -->
            <section class="roles">
                <a href="../../customer/backend/kategori_jasa.php" class="role">
                    <span class="mono">Saya customer</span>
                    <span class="role-title">Lihat jasa <span aria-hidden="true">→</span></span>
                </a>
                <a href="../../editor/auth/backend/login.php" class="role">
                    <span class="mono">Saya editor</span>
                    <span class="role-title">Kelola jasa <span aria-hidden="true">→</span></span>
                </a>
            </section>

        </main>

        <!-- kaki halaman -->
        <footer class="footer mono">
            <span>sekilasrv © <?= e($tahun) ?></span>
            <span>Menyediakan informasi jasa untuk kebutuhan desain anda.</span>
        </footer>

    </div>

</body>

</html>
