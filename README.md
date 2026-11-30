# POS Apotek

POS apotek berbasis PHP native, PDO, MySQL, vanilla JavaScript, dan Tailwind CSS.

## Status fitur

- Auth menyediakan pengambilan CSRF token, login, pemeriksaan sesi, refresh, dan logout.
- Employees menyediakan list, detail, create, update, status, dan reset password oleh admin.
- Suppliers menyediakan list, detail, create, update, dan status untuk admin/apoteker.
- Master products menyediakan pilihan kategori, bentuk sediaan, satuan, list, detail, create, update profil, dan status untuk admin/apoteker.
- Endpoint purchasing dan penerimaan barang belum tersedia.

Product baru selalu dimulai dengan stok `0.000`. Kategori dan bentuk sediaan boleh `NULL`. Satuan stok wajib merupakan salah satu satuan produk dengan faktor konversi `1`; satuan tambahan memakai faktor konversi bilangan bulat positif. Endpoint create product tidak menerima jumlah stok atau harga jual. Perubahan stok harus mengikuti alur penerimaan barang.

## Endpoint API

Semua endpoint memerlukan sesi aktif. Request mutasi juga memerlukan `Origin` yang sesuai konfigurasi aplikasi dan token CSRF melalui cookie `csrf_token` serta header `X-CSRF-Token`.

### Auth

| Metode | Endpoint |
| --- | --- |
| GET | `/auth/csrf-token.php` |
| POST | `/auth/login-process.php` |
| GET | `/auth/me.php` |
| POST | `/auth/refresh.php` |
| POST | `/auth/logout.php` |

### Employees

Akses endpoint employees dibatasi ke admin.

| Metode | Endpoint |
| --- | --- |
| GET | `/api/employees/list.php` |
| GET | `/api/employees/detail.php?id=EMP-00001` |
| POST | `/api/employees/create.php` |
| PUT | `/api/employees/update.php?id=EMP-00001` |
| PATCH | `/api/employees/status.php?id=EMP-00001` |
| POST | `/api/employees/password.php?id=EMP-00001` |

### Suppliers

Akses endpoint suppliers dibatasi ke admin dan apoteker.

| Metode | Endpoint |
| --- | --- |
| GET | `/api/suppliers/list.php` |
| GET | `/api/suppliers/detail.php?id=SUP-00001` |
| POST | `/api/suppliers/create.php` |
| PUT | `/api/suppliers/update.php?id=SUP-00001` |
| PATCH | `/api/suppliers/status.php?id=SUP-00001` |

Constraint unik yang tercatat pada database test adalah pasangan `(supplier_phone, supplier_email)`, bukan email sendiri. Karena itu, dua supplier dapat memakai email sama jika nomor teleponnya berbeda.

### Products

Akses endpoint master products dibatasi ke admin dan apoteker.

| Metode | Endpoint |
| --- | --- |
| GET | `/api/products/option.php` |
| GET | `/api/products/list.php` |
| GET | `/api/products/detail.php?id=PRD-00001` |
| POST | `/api/products/create.php` |
| PUT | `/api/products/update.php?id=PRD-00001` |
| PATCH | `/api/products/status.php?id=PRD-00001` |

`option.php` menyediakan pilihan kategori, bentuk sediaan, dan satuan aktif. Create menyimpan profil, satuan produk, pengaturan margin, serta stok awal nol. Update profil tidak mengubah stok, satuan, atau harga. Produk yang sudah memiliki riwayat sebaiknya dinonaktifkan, bukan dihapus.

## Pengujian

### PHPUnit

Test memanggil handler PHP secara langsung, bukan melalui HTTP/web server. Jalankan dari PowerShell di folder project:

```powershell
vendor\bin\phpunit.bat
```

Bootstrap test menggunakan database `test_pos_apotek_target`; `ProductEndpointTestCase` juga memeriksa nama database sebelum menyiapkan fixture. Beberapa test auth, employees, suppliers, dan sequence menjalankan `TRUNCATE`. Jangan jalankan test terhadap database development/Postman atau produksi. `phpunit.xml.dist` saat ini menyebut nama database berbeda; konfigurasi koneksi test di `tests/bootstrap.php` yang dipakai untuk test dengan `testDbConfig`.

Test handler tersedia untuk auth, employees, suppliers, products, dan allocator ID. Test product dipisah per endpoint di `tests/products/`. Belum semua hal yang diuji handler diuji melalui HTTP.

### Postman

Import collection dan environment dari folder `postman/`:

- `pos-apotek-auth-supplier.postman_collection.json`
- `pos-apotek-local.postman_environment.json`

Collection mencakup auth, employees, suppliers, dan products. Collection mendefinisikan 48 assertion; angka tersebut bukan laporan hasil run. Isi kredensial admin di environment lokal dan sesuaikan `baseUrl` serta `appOrigin` dengan domain HTTPS development. Cookie sesi dikelola Postman Cookie Jar.

Collection membuat data uji employee, supplier, dan product. Endpoint status menonaktifkan data uji, tetapi tidak menghapusnya. Jalankan hanya terhadap database latihan yang aman diubah. Jangan mengekspor environment berisi kredensial atau rahasia.

## Database dan pengembangan berikutnya

Skema dan aturan bisnis dijelaskan di [dokumentasi skema target](docs/README_pos_apotek_target.md), sedangkan konfigurasi koneksi dijelaskan di [panduan koneksi database](docs/database-connection.md). Penerimaan barang dan pergerakan stok direncanakan memakai tabel goods receipt, batch, dan inventory movements, tetapi endpoint purchasing/penerimaan belum tersedia.

`api/selling.php` dan `api/get_products.php` masih perlu dicocokkan dengan skema target sebelum digunakan sebagai bagian dari alur API aktif.

## Teknologi

- PHP native dan PDO
- MySQL
- Vanilla JavaScript
- Tailwind CSS
- `firebase/php-jwt`
- PHPUnit

## Dokumentasi

- [Ringkasan dan cara kerja proyek](ringkasan-pos-apotek.md)
- [Skema database dan aturan bisnis](docs/README_pos_apotek_target.md)
- [Koneksi database](docs/database-connection.md)
- [Panduan belajar](docs/learning/README.md)
- [Login dan sesi](docs/learning/login/README.md)
- [API Employees](docs/learning/employees/README.md)
- [API Suppliers](docs/learning/supplier/README.md)
