WEB KONSERVASI ENERGI (PHP + MySQL / XAMPP)

1. Salin folder ini ke  C:\xampp\htdocs\konservasi_adam
2. Jalankan Apache & MySQL di XAMPP.
3. phpMyAdmin -> Import -> pilih konservasi_energi_adam.sql (database peminjaman_alat_adam terbuat otomatis).
4. Buka http://localhost/konservasi_adam/
5. Login contoh (password semua: password):  admin / guru / siswa

Catatan:
- Koneksi DB ada di config.php (default user root, tanpa password).
- Akun Siswa terhubung ke data siswa bila username = NIS (mis. 1001). Siswa yang terhubung hanya melihat checklistnya sendiri.
  Akun contoh 'siswa' tidak terhubung, jadi bisa memilih siswa saat mengisi checklist.
