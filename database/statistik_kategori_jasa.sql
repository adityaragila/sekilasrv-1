create table statistik_kategori_jasa (

    id_kategori_jasa int primary key,
    jumlah_kunjungan int not null default 0,

    foreign key (id_kategori_jasa)
    references kategori_jasa(id_kategori_jasa)
    
    -- menghapus data induk dan turunan secara otomatis
    on delete cascade
);