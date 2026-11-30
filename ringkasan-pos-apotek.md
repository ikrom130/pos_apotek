# Ringkasan rujukan proyek POS Apotek

Diperbarui: 30 November 2026

## Tujuan dan cara kerja

- Pengguna membangun POS Apotek bertahap sambil belajar serta ingin memahami alur dan alasan kode.
- Source project berada di `D:\Project\PHP\pos_apotek`. Pengguna menulis dan mengubah file PHP sendiri. Codex boleh memeriksa source; perubahan source hanya dilakukan jika diminta.
- Pengguna menggunakan Git lokal. Periksa status/diff sebelum perubahan; jangan reset/clean atau menimpa perubahan pengguna.
- Jangan membaca/menyalin `.env`, private key, kredensial database, token, atau password ke dokumentasi/Git.
- PHPUnit dan database dapat mengubah atau mengosongkan data. Jangan menjalankannya tanpa permintaan eksplisit dan pemeriksaan konfigurasi.
- Jika diminta menghasilkan file, ikuti format yang diminta pengguna. Untuk dokumentasi, edit langsung hanya bila diminta; jangan membuat file PHP sebagai pengganti.

## Project dan runtime

- Stack: PHP native, PDO, MySQL, vanilla JavaScript, Tailwind CSS, Laravel Herd, `firebase/php-jwt`.
- Origin lokal yang digunakan untuk pengujian: `https://pos_apotek.test`. Request mutasi perlu `Origin` sesuai `APP_ORIGIN`, CSRF, dan cookie sesuai implementasi. Cookie `Secure` memerlukan HTTPS.
- Auth menyediakan `csrf-token.php`, `login-process.php`, `me.php`, `refresh.php`, dan `logout.php`. Cookie auth HttpOnly/Secure/SameSite=Strict; jangan menyimpan token sesi di localStorage atau membagikannya lewat environment/log.

## Employees

- Endpoint di `api/employees/`: list, detail, create, update, status, dan password. Akses admin; status nonaktif mencabut sesi. Tidak tersedia delete.
- `password.php` merupakan reset oleh admin untuk pegawai lain menggunakan `new_password`. Endpoint menolak reset diri dan target nonaktif; setelah sukses sesi target dicabut.
- PHPUnit handler berada di `tests/employees/`; ini bukan pengganti pengujian HTTP/cookie.

## Suppliers

- Folder aktif `api/suppliers/` (plural): list, detail, create, update, status. Tidak tersedia delete. Semua endpoint mensyaratkan sesi dan role admin/apoteker; mutasi juga memeriksa CSRF/Origin.
- Create menghasilkan ID `SUP-...` melalui `id_sequences` di dalam transaksi. Validasi nama 2–100 karakter, telepon opsional 8–15 karakter, email opsional, alamat opsional maksimal 255 karakter.
- Constraint unik pada database test adalah pasangan `(supplier_phone, supplier_email)`, bukan email sendiri. Test update yang hanya menduplikasi email sementara telepon berbeda tidak akan menimbulkan konflik; assertion 409 perlu menguji pasangan yang sama, atau constraint skema perlu diubah jika email harus unik sendiri.
- Setup test supplier memakai `TRUNCATE`; test create juga mengosongkan `id_sequences`. Handler memetakan SQLSTATE 23000 sebagai duplikasi secara umum, sehingga constraint lain berisiko mendapat pesan yang sama.

## Products

- Endpoint aktif `api/products/`: `option.php`, `list.php`, `detail.php`, `create.php`, `update.php`, dan `status.php`. Role yang diizinkan admin/apoteker.
- Test per endpoint berada di `tests/products/`, dibantu `ProductEndpointTestCase.php`.
- Kategori dan bentuk sediaan boleh `NULL`. Create membuat stok awal `0.000` dan tidak menerima input stok. Satuan stok harus terdaftar sebagai unit product dengan faktor konversi `1`; unit tambahan memakai faktor konversi bilangan bulat positif.
- Update hanya mengubah profil dasar. Pengaturan satuan/harga dan alur penerimaan stok belum disediakan oleh endpoint product. Penambahan stok hanya boleh dilakukan melalui alur penerimaan/purchasing yang belum dibuat.

## Postman

- Collection: `postman/pos-apotek-auth-supplier.postman_collection.json`.
- Environment: `postman/pos-apotek-local.postman_environment.json`.
- Collection mencakup auth, employees, suppliers, dan products. File saat ini mendefinisikan 48 assertion; ini bukan hasil run terakhir atau klaim semua test berhasil.
- Collection membuat record uji employee, supplier, dan product; endpoint status menonaktifkannya. Tidak ada endpoint delete. Jalankan hanya terhadap database latihan yang aman diubah, dan jangan ekspor environment berisi kredensial/rahasia.

## PHPUnit dan keamanan database

- Test tersedia di `tests/auth/`, `tests/employees/`, `tests/suppliers/`, `tests/products/`, dan `tests/IdSequenceTest.php`.
- `tests/bootstrap.php` menetapkan `testDbConfig` dengan database `test_pos_apotek_target`, terpisah dari konfigurasi runtime aplikasi. `ProductEndpointTestCase` memeriksa nama database sebelum menyiapkan fixture.
- `phpunit.xml.dist` saat ini mencantumkan nama database yang berbeda dari `tests/bootstrap.php`; periksa keduanya bila konfigurasi test berubah.
- Sejumlah test menjalankan `TRUNCATE` pada tabel terkait employee, sesi, refresh token, login attempts, suppliers, dan sequence. Gunakan database disposable yang terpisah dari database aplikasi/Postman/produksi.
- Tidak ada PHPUnit maupun request Postman yang dijalankan saat dokumentasi ini diperbarui.

## Status dan dokumentasi

Endpoint master product telah tersedia, sementara endpoint purchasing/penerimaan belum tersedia. `api/selling.php` dan `api/get_products.php` masih perlu dicocokkan dengan skema target sebelum dijadikan alur API aktif.

Dokumen skema target adalah rancangan bisnis dan perlu dibaca bersama dump SQL terbaru serta struktur aktual. SQL schema/validation yang disebut dalam dokumen lama tidak berada di root project saat diperiksa. README project dan panduan belajar memuat status implementasi yang lebih baru.
