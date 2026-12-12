# LMS Bimbel QTA (PHP native + MySQL + Tailwind) - Tahap 1-3

## Menjalankan
1. Impor `database/schema.sql` ke MySQL (phpMyAdmin atau `mysql < database/schema.sql`).
2. Sesuaikan `config.php` (host, user, password DB).
3. Jalankan: `php -S localhost:8000` di folder ini (PHP 8.1+, ekstensi pdo_mysql).
4. Buka `http://localhost:8000/setup.php` sekali untuk membuat admin, catat password sementara, lalu HAPUS `setup.php`.
5. Login di `/login.php`.

Tailwind memakai CDN agar langsung jalan. Untuk produksi, ganti dengan build Tailwind CLI.

## Tahap 2: tryout, latihan, subtes, soal
- Baru: `tryout.php`, `latihan.php`, `paket_form.php`, `paket_detail.php`, `soal_daftar.php`, `soal_form.php`, `app/paket*.php`, `app/penilaian.php`.
- Bila database tahap 1 sudah dibuat, skema tidak berubah (tabel sudah lengkap).
- Belum: upload gambar soal, urutkan ulang soal, render Markdown/rumus, arsip pengaturan setelah terbit, hasil dan pengerjaan siswa.

## Tahap 3: sisi siswa dan hasil
- Baru: `app/pengerjaan.php`, `app/siswa_paket.php`, `kerja.php`, `hasil_siswa.php`, `hasil.php`. `tryout.php` dan `latihan.php` kini membedakan siswa vs admin/tutor.
- Aturan: subtes tryout sekali per percobaan; timer subtes tetap jalan walau keluar; latihan bisa diulang, timer bisa dijeda lewat tombol Keluar (bila diatur 'berhenti'); pembahasan tryout mengikuti pengaturan paket.
- Pengerjaan yang waktunya habis diselesaikan otomatis saat halaman berikutnya dibuka (nanti pindah ke cron).
- Belum: dashboard tutor/siswa, absensi, vocabulary, profil, upload gambar, render Markdown/rumus.

### Penyesuaian setelah membaca tryout_siswa.py
- Siswa tetap melihat tryout berstatus ditutup (hasil dan pembahasan), tanpa bisa memulai subtes baru.
- Hanya satu subtes berjalan pada satu waktu di semua tryout; batas subtes = waktu mulai + durasi (tidak dipotong waktu tutup).
- Halaman detail tryout menampilkan hasil per percobaan dan skor total (rata-rata semua subtes, yang belum dikerjakan = 0).
- Pembahasan 'segera setelah selesai' berlaku per subtes yang sudah selesai.
