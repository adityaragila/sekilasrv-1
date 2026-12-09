-- membuat view informasi jasa
create or replace view view_informasi_jasa as
select
    dj.id_detail_jasa,
    dj.nama_jasa,
    dj.deskripsi_jasa,
    dj.harga_jasa,
    dj.estimasi_pengerjaan,
    dj.gambar_portofolio,
    dj.tanggal_upload,
    kj.id_kategori_jasa,
    kj.nama_kategori,
    e.no_wa,
    e.username_ig
from detail_jasa dj
join kategori_jasa kj
    on dj.id_kategori_jasa = kj.id_kategori_jasa
join editor e
    on dj.id_editor = e.id_editor;

-- customer/backend/detail_jasa.php