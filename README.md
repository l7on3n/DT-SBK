# BK SMK 1

Aplikasi bimbingan dan konseling sekolah berbasis PHP dan MySQL/MariaDB.

## Persyaratan

- PHP 8.1 atau lebih baru dengan ekstensi `mysqli`
- MySQL atau MariaDB

## Instalasi

Atur koneksi database di `connection.php` dan `setup.php`. Kedua file memakai pengaturan koneksi masing-masing.

```bash
php setup.php
```

Setup membuat database dan tabel jika database belum ada. Jika database sudah ada, perintah ini tidak mengubah apa pun.

```bash
php setup.php --dummy
```

Opsi `--dummy` mengisi database baru dengan contoh guru, kelas, siswa, akun, dan sesi konseling.

```bash
php setup.php --reset
php setup.php --reset --dummy
```

`--reset` menghapus database beserta seluruh isinya, lalu membuatnya kembali. Gunakan hanya jika data lama memang boleh dihapus. Jika database sudah ada, `--dummy` perlu dipakai bersama `--reset`.

Setup mencetak password sementara akun `admin`. Dengan `--dummy`, setup juga mencetak password untuk akun `guru.dummy` dan `siswa.dummy`. Simpan password tersebut karena tidak ditampilkan lagi.

Jalankan aplikasi secara lokal:

```bash
php -S localhost:8000
```

Buka `http://localhost:8000/` lalu masuk dengan akun Admin yang dibuat oleh setup.

## Menu dan akses

| Menu | Fungsi | Akses |
|---|---|---|
| Konseling | Melihat, menambah, mengubah, dan menghapus sesi konseling | Admin, Wali Kelas |
| Konseling | Melihat riwayat konseling milik sendiri | Siswa |
| Pengguna | Mengelola akun login | Admin |
| Siswa | Mengelola data siswa | Admin |
| Guru | Mengelola data guru | Admin |

Data siswa mencakup NISN, nama, jenis kelamin, tanggal lahir, kelas, dan nomor HP. Data guru mencakup NIP, nama, jenis kelamin, dan nomor HP. Akun login untuk siswa atau guru dibuat dari menu Pengguna setelah profilnya tersedia.

Siswa dan guru yang masih terkait akun atau sesi konseling tidak dapat dihapus. Hapus relasi tersebut terlebih dahulu.

## Struktur database

- `guru`: data guru dan wali kelas
- `kelas`: nama kelas, jurusan, dan wali kelas
- `siswa`: profil siswa dan kelas
- `akun`: username, password hash, peran, serta relasi ke guru atau siswa
- `konseling`: sesi konseling siswa dengan guru BK

## File utama

- `dashboard.php`: daftar konseling dan riwayat siswa
- `data.php`: daftar pengguna, siswa, dan guru
- `form.php`: form tambah dan ubah data
- `auth.php`: sesi, otorisasi, escaping HTML, dan token CSRF
- `connection.php`: koneksi aplikasi ke database
- `setup.php`: pembuatan/reset database dan data contoh

Password disimpan menggunakan `password_hash()`. Form yang mengubah data memakai token CSRF, dan query yang menerima input menggunakan prepared statements.
