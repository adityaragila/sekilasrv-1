-- membuat function untuk menambah jumlah kunjungan kategori jasa
create or replace function tambah_kunjungan(p_id_kategori_jasa int)
returns void
language plpgsql
as $$
begin
    update statistik_kategori_jasa
    set jumlah_kunjungan = jumlah_kunjungan + 1
    where id_kategori_jasa = p_id_kategori_jasa;
end;
$$;

-- customer/backend/detail_jasa.php