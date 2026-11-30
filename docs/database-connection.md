# Koneksi Database

## Tujuan

Aplikasi PHP terhubung ke MySQL menggunakan PDO melalui `config/database.php`. Konfigurasi runtime aplikasi dan koneksi PHPUnit merupakan jalur terpisah.

## Konfigurasi aplikasi

`config/database.php` memuat nilai environment dari `.env` di root project, lalu membangun koneksi PDO. Atur konfigurasi lokal melalui environment aplikasi, tanpa menaruh kredensial ke dokumentasi atau Git.

| Variabel | Fungsi |
| --- | --- |
| `DB_HOST` | Host MySQL |
| `DB_PORT` | Port MySQL |
| `DB_NAME` | Nama database aplikasi |
| `DB_USER` | Username MySQL |
| `DB_PASS` | Password MySQL |

Jika `DB_NAME` tidak diatur, `config/database.php` menggunakan nilai fallback yang ditetapkan di source. Untuk menghindari salah sambung, isi konfigurasi database lokal secara eksplisit.

Contoh penggunaan di PHP:

```php
require_once __DIR__ . '/config/database.php';

$database = new Database();
$pdo = $database->getConnection();
```

## Koneksi PHPUnit

`tests/bootstrap.php` menetapkan konfigurasi test tersendiri melalui `testDbConfig`; test yang menggunakan helper ini terhubung ke database `test_pos_apotek_target`. Konfigurasi ini tidak mengambil koneksi dari konfigurasi runtime aplikasi. `phpunit.xml.dist` saat ini mencantumkan nama database berbeda, sehingga periksa bootstrap sebelum menjalankan test.

Beberapa test menjalankan `TRUNCATE` pada tabel. Jalankan PHPUnit hanya pada database test disposable yang boleh dikosongkan, jangan pada database aplikasi, Postman, atau produksi. `ProductEndpointTestCase` memiliki pemeriksaan nama database sebelum menyiapkan fixture.

Test memanggil handler secara langsung. PHPUnit tidak memverifikasi koneksi browser/HTTP, cookie, Origin, dan perilaku web server; gunakan Postman untuk pemeriksaan HTTP.

## Pemeriksaan koneksi

- Pastikan ekstensi PHP `PDO` dan `pdo_mysql` aktif pada runtime yang dipilih aplikasi.
- Pastikan host, port, nama database, dan user sesuai konfigurasi lokal.
- Gunakan skrip atau endpoint pemeriksaan yang memang tersedia di project; jangan mengandalkan `test_connection.php` karena file tersebut tidak ada di root project saat dokumentasi ini diperbarui.
- Jangan mencetak isi `.env`, password, atau token ke log maupun dokumentasi.
