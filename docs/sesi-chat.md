# Lampiran Sesi Chat LLM — Tugas UTS IPPL

**Aplikasi:** Adil Listrik Kos
**Tanggal sesi:** 17 Desember 2026
**Sumber:** Sesi chat pemrograman dengan agen AI (Codebuff / Buffy) untuk pengembangan aplikasi dan penyusunan laporan UTS.

> Catatan sanitasi: tidak ada token akses, API key, atau kata sandi rahasia yang muncul dalam sesi ini.
> Konfigurasi database yang dipakai adalah bawaan lokal Laragon/XAMPP (`host 127.0.0.1`, `user root`, tanpa kata sandi) dan hanya berlaku di komputer lokal.
> Path lokal dan nama proses telah dipertahankan apa adanya karena bukan rahasia; kredensial apa pun telah dihapus.

---

## Ringkasan percakapan (urut waktu)

### 1. Pengecekan awal proyek
- **Pengguna:** Menanyakan apakah sudah ada database di proyek.
- **Asisten:** Memeriksa folder proyek; awalnya kosong. Setelah dicek ulang, ditemukan proyek PHP statis "Adil Listrik Kos" (index.php, src/Calculator.php, data/sample.php, assets/, tests/, docs/). Menyimpulkan **belum ada database** dan README memang menyatakan aplikasi berjalan tanpa database.

### 2. Penambahan database
- **Pengguna:** "buat sekarang, dan pastikan sistem bisa berjalan, buat di laragon databasenya"
- **Asisten:**
  - Memeriksa lingkungan: PHP 8.3.33 Laragon, MariaDB 10.11.19 aktif di port 3306, ekstensi `pdo_mysql` tersedia.
  - Membuat `database/schema.sql` (database `adil_listrik_kos`, tabel `perhitungan` dan `hasil_kamar`), `database/setup.php`, `src/Database.php` (PDO), dan `src/PerhitunganRepository.php`.
  - Mengubah `index.php`: setiap perhitungan valid disimpan ke database, redirect ke `index.php?riwayat=ID`, dan menampilkan bagian "Riwayat perhitungan tersimpan" (10 terakhir).
  - Menjalankan setup dan tes: database terbentuk, 19 tes kalkulator lulus, uji HTTP POST → 303 redirect → data tersimpan dan tampil di riwayat.
  - Memperbarui README.

### 3. Cara menjalankan
- **Pengguna:** Meminta cara menjalankan sistem secara singkat, lalu menanyakan apakah bisa dijalankan di terminal PowerShell.
- **Asisten:** Menjelaskan `php -v` tidak dikenali karena PHP belum masuk PATH; memberi alternatif memakai path lengkap `D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` atau terminal Laragon.
- **Pengguna:** "tolong buat sampai bisa saya jalankan sistem ini"
- **Asisten:**
  - Memeriksa proses yang berjalan: Apache & MariaDB aktif berasal dari `C:\xampp1`, sedangkan Laragon belum berjalan; PHP Laragon tetap bisa dipakai.
  - Membuat launcher `jalankan.bat` (memilih PHP Laragon → XAMPP → PATH, menjalankan `database/setup.php`, lalu server `php -S localhost:8000` dan membuka browser).
  - Menguji launcher: server memakai PHP 8.3.33 Laragon, GET 200 menampilkan halaman + riwayat, POST menyimpan data dan redirect 303 ke halaman riwayat. Data uji dibersihkan.
  - Menjelaskan bahwa di PowerShell perintah dijalankan dengan `.\jalankan.bat`.

### 4. Penyusunan laporan UTS (Boundary Value Analysis)
- **Pengguna:** Meminta dibuatkan PDF laporan UTS dengan struktur: identitas & aplikasi, fitur & aturan batas, tabel kasus uji, bukti & kesimpulan, serta lampiran sesi chat.
- **Asisten:**
  - Memilih aturan batas: **"Jumlah hari harus bilangan bulat 1–31"** (`Calculator::validate()`), batas atas 31 diuji dengan nilai 30 (di bawah), 31 (tepat batas), dan 32 (di atas).
  - Menyiapkan data lain yang sama untuk semua kasus: total Rp 300.000; biaya tetap 0; alat bersama Lampu lorong 10 W × 4 × 12 jam; Kamar 1 – Rani (Laptop 65 W × 1 × 8 jam); Kamar 2 – Budi (AC 400 W × 1 × 8 jam).
  - Menetapkan hasil yang diharapkan sebelum eksekusi:
    - Hari 30 → diterima; total 126,0 kWh; Kamar 1 Rp 54.286; Kamar 2 Rp 245.714; tersimpan.
    - Hari 31 → diterima; total 130,2 kWh; Kamar 1 Rp 54.286; Kamar 2 Rp 245.714; tersimpan.
    - Hari 32 → ditolak dengan pesan "Jumlah hari harus bilangan bulat 1–31."; tidak ada hasil; tidak tersimpan.
  - Menjalankan tiap nilai melalui antarmuka web (`http://localhost:8000/index.php`) di browser Chrome dan mengambil tangkapan layar sebagai bukti (`docs/uts-hari-30.png`, `docs/uts-hari-31.png`, `docs/uts-hari-32.png`).
  - Hasil aktual: hari 30 tersimpan sebagai riwayat #2 (126,0 kWh); hari 31 tersimpan sebagai riwayat #3 (130,2 kWh); hari 32 ditolak (HTTP 200 dengan pesan validasi, tidak ada baris baru di database). Ketiga kasus **Lulus**.
  - Menyusun laporan dalam format PDF (`docs/Laporan-UTS-Adil-Listrik-Kos.pdf`).

---

## Pernyataan penggunaan LLM

Aplikasi dan laporan ini dibuat dengan bantuan LLM (agen pemrograman Codebuff/Buffy). Seluruh hasil perhitungan dan pengujian diverifikasi langsung dengan menjalankan aplikasi dan membaca keluaran aktual, bukan hanya disalin dari saran LLM. Salinan sesi ini disertakan sebagai lampiran; kredensial/token telah disamarkan.
