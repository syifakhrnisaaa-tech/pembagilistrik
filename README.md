# Adil Listrik Kos

**Dibuat oleh:** Asy Syifa Khairunnisa · Tugas IPPL Semester 5

Aplikasi web PHP untuk membagi tagihan listrik kos **secara adil** berdasarkan alat listrik yang dipakai tiap kamar.
Fitur utama bisa langsung dicoba **tanpa login** — halaman sudah terisi data contoh.

![Tampilan desktop](docs/bukti-desktop.png)

## Masalah yang diselesaikan

**Siapa yang mengalami:** saya sendiri dan teman-teman saya sebagai penghuni kos. Di tempat kami, listrik dipakai bersama lewat satu meteran dan tagihannya dibagi rata.

**Masalahnya:** pembagian rata terasa tidak adil karena pemakaian listrik tiap kamar tidak sama. Penghuni yang memakai lebih sedikit tetap membayar sebesar penghuni yang memakai lebih banyak.

**Yang ingin dilakukan dengan lebih mudah:** menentukan jumlah yang harus dibayar tiap kamar berdasarkan alat listrik yang benar-benar dipakai, dengan cara yang bisa dijelaskan dan diterima semua penghuni, lalu membagikan hasilnya ke penghuni lain.

## Fitur utama

**Kalkulator pembagian tagihan listrik per kamar.**

1. Isi total tagihan bulan ini (dan biaya tetap, bila ada).
2. Isi alat bersama (lampu lorong, pompa air) — dibagi sama rata.
3. Isi alat tiap kamar: nama, watt, jumlah, jam pakai per hari.
4. Klik **Hitung pembagian** → tabel jumlah yang dibayar tiap kamar, persentase, selisih dibanding bagi rata, dan tombol **Salin untuk grup WhatsApp**.

Kamar bisa ditambah/dihapus, alat bisa ditambah/dihapus. Jumlah seluruh kamar selalu **tepat sama** dengan total tagihan (pembulatan memakai metode *largest remainder*).

### Cara menghitung

| Langkah | Rumus |
|---|---|
| Pemakaian alat | `watt × jumlah × jam/hari × hari ÷ 1000` = kWh/bulan |
| Pemakaian bersama | total kWh alat bersama ÷ jumlah kamar |
| Biaya tetap | dibagi sama rata |
| Sisa tagihan | dibagi sebanding dengan kWh tiap kamar (sendiri + bagian bersama) |

Data contoh (4 kamar, total Rp 520.000) ada di `data/sample.php`.

Setiap perhitungan yang valid otomatis disimpan ke database **MariaDB/MySQL Laragon** (database `adil_listrik_kos`), dan 10 perhitungan terakhir bisa dibuka lagi lewat bagian **Riwayat perhitungan tersimpan**.

## Cara cepat (Windows)

Klik dua kali `jalankan.bat` (atau di PowerShell: `.\jalankan.bat`). Skrip itu otomatis:

1. mencari `php.exe` (Laragon, lalu XAMPP, lalu PATH),
2. membuat database & tabel bila belum ada (`php database/setup.php`),
3. menjalankan server di <http://localhost:8000> dan membuka browser.

## Cara menjalankan (Laragon)

Kebutuhan: **PHP 8.0 atau lebih baru** (dicoba pada PHP 8.3.33 bawaan Laragon) dengan ekstensi `pdo_mysql`, dan **MariaDB/MySQL Laragon** yang sudah berjalan. Tanpa Composer, tanpa login.

1. Pastikan Laragon berjalan (menu **Start All** / MariaDB aktif di port 3306).
2. Buat database dan tabelnya (sekali saja, aman diulang):

   ```bash
   php database/setup.php
   ```

   Hasil yang diharapkan: `Database 'adil_listrik_kos' siap. Tabel: hasil_kamar, perhitungan`.
   Bisa juga dengan mengimpor `database/schema.sql` lewat HeidiSQL/phpMyAdmin.

3. Jalankan aplikasi:

   ```bash
   php -S localhost:8000
   ```

   Atau salin folder ini ke `C:/laragon/www/listrik` lalu buka `http://listrik.test` (atau `http://localhost/listrik`).

4. Buka <http://localhost:8000>. Halaman langsung menampilkan contoh hasil; ubah isian lalu klik **Hitung pembagian** — hasil tersimpan dan tampil di riwayat.

### Konfigurasi database

Default mengikuti bawaan Laragon: host `127.0.0.1`, port `3306`, database `adil_listrik_kos`, user `root`, password kosong. Bisa diubah lewat environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (lihat `src/Database.php`).

### Struktur database

| Tabel | Isi |
|---|---|
| `perhitungan` | satu baris per perhitungan: total, biaya tetap, hari, total kWh, kWh bersama, tarif, rata-rata, input form (`input_json`), waktu dibuat |
| `hasil_kamar` | hasil per kamar: nama kamar, kWh sendiri/bersama/total, bayar, persen, selisih vs bagi rata (relasi ke `perhitungan`, hapus berantai) |

## Pengujian

```bash
php tests/test.php
```

Menguji perhitungan (jumlah selalu pas, pembagian rata saat tanpa pemakaian, area bersama), validasi input, dan parsing format rupiah.
Hasil terakhir: **19 lulus, 0 gagal**.

## Struktur proyek

```
index.php                  halaman + form + tampilan hasil + riwayat
database/schema.sql        definisi database & tabel (MariaDB/MySQL)
database/setup.php         skrip pembuat database di Laragon
src/Calculator.php         logika parsing, validasi, dan perhitungan
src/Database.php           koneksi PDO ke database Laragon
src/PerhitunganRepository.php  simpan & baca riwayat perhitungan
data/sample.php            data contoh
assets/style.css           tampilan (responsif, mendukung mode gelap)
assets/app.js              tambah/hapus kamar & alat, tombol salin
tests/test.php             tes otomatis tanpa framework
docs/                      bukti tampilan (desktop & mobile)
```

## Keamanan & batasan

- Semua keluaran di-escape (`htmlspecialchars`); input divalidasi di sisi server (rentang watt, jam, jumlah, total).
- Perhitungan yang valid disimpan ke database lokal Laragon (`adil_listrik_kos`); tidak ada data pribadi selain nama kamar/penghuni dan data alat yang diisi.
- Hasil adalah **estimasi** dari data yang dimasukkan, bukan pengukuran meteran. Akurasi bergantung pada kejujuran perkiraan jam pakai.

## Bukti fitur berjalan

| Desktop | Mobile |
|---|---|
| ![desktop](docs/bukti-desktop.png) | ![mobile](docs/bukti-mobile.png) |

## Penggunaan LLM

Proyek ini dibuat dengan bantuan Claude (Anthropic). Salinan sesi chat yang digunakan ada di `docs/sesi-chat.md`.