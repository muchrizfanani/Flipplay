# Panduan Belajar FlipPlay REST API

Panduan ini menjelaskan project dari alur request sampai database. Tujuannya agar kamu dapat menjelaskan alasan di balik implementasi, bukan hanya menjalankan endpoint.

## 1. Gambaran project

FlipPlay menyimpan katalog **Media** dan koleksi pribadi **User**. API menerima request JSON, memvalidasi data, menjalankan operasi database, lalu mengirim response JSON.

```text
Postman / aplikasi klien
        |
        v
routes/api.php
        |
        v
Form Request (validasi input)
        |
        v
Controller (alur aplikasi)
        |
        v
Eloquent Model <----> SQLite / MySQL
        |
        v
API Resource (format response JSON)
```

Komponen utama:

| Komponen | Tugas |
| --- | --- |
| Route | Memetakan HTTP method dan URL ke controller |
| Form Request | Memeriksa input sebelum controller dijalankan |
| Controller | Mengatur operasi yang diminta klien |
| Model | Merepresentasikan tabel dan relasi database |
| Migration | Mendefinisikan struktur tabel |
| API Resource | Menentukan bentuk JSON yang dikirim |
| Seeder | Mengisi data awal untuk demo |

## 2. Struktur project yang perlu dikenal

- [routes/api.php](routes/api.php): semua endpoint API.
- [app/Models/Media.php](app/Models/Media.php): model katalog media, field yang dapat diisi, tipe data, dan relasi ke user.
- [app/Models/User.php](app/Models/User.php): model akun dan relasi ke media.
- [app/Http/Controllers/Api/MediaController.php](app/Http/Controllers/Api/MediaController.php): CRUD dan pencarian media.
- [app/Http/Controllers/Api/UserController.php](app/Http/Controllers/Api/UserController.php): daftar dan detail user.
- [app/Http/Controllers/Api/UserCollectionController.php](app/Http/Controllers/Api/UserCollectionController.php): melihat, menambah, dan menghapus media dari koleksi.
- [app/Http/Requests/](app/Http/Requests/): aturan validasi request.
- [app/Http/Resources/](app/Http/Resources/): format response JSON.
- [database/migrations/](database/migrations/): definisi tabel dan foreign key.
- [database/seeders/DemoSeeder.php](database/seeders/DemoSeeder.php): data demo.
- [tests/Feature/MediaApiTest.php](tests/Feature/MediaApiTest.php): tes otomatis alur API.
- [FlipPlay.postman_collection.json](FlipPlay.postman_collection.json): request Postman siap impor.

## 3. Database dan relasi

### Tabel utama

- `users`: memakai tabel Laravel, berisi nama, email, password, dan `subscription_tier`.
- `media`: berisi judul, tipe (`anime` atau `manga`), genre, rating, tahun rilis, serta detail khusus anime/manga.
- `media_user`: tabel pivot yang menghubungkan user dengan media.

Relasinya **many-to-many**: satu user bisa menyimpan banyak media, dan satu media bisa disimpan banyak user.

```text
users 1 --- banyak media_user banyak --- 1 media
```

Karena relasinya banyak-ke-banyak, daftar media koleksi tidak disimpan sebagai array di tabel `users`. Setiap pasangan user-media disimpan sebagai satu baris pada pivot.

Pada model, bentuk relasinya:

```php
// User
return $this->belongsToMany(Media::class)->withTimestamps();

// Media
return $this->belongsToMany(User::class)->withTimestamps();
```

`withTimestamps()` meminta Eloquent mengisi `created_at` dan `updated_at` pada pivot ketika relasi berubah. Foreign key pivot memiliki cascade delete sehingga relasi ikut terhapus jika user atau media dihapus.

### Migration dan seeder

Migration **mendefinisikan struktur**, bukan mengisi data katalog. Seeder menyediakan `Demo User` dan tiga media fiktif agar endpoint bisa langsung dicoba.

```bash
php artisan migrate --seed
```

Untuk menghapus seluruh isi database lokal lalu membuat ulang tabel dan data demo:

```bash
php artisan migrate:fresh --seed
```

> Perintah `migrate:fresh` menghapus semua data pada database yang dipakai. Gunakan hanya untuk database demo.

## 4. Alur satu request API

Contoh: membuat media dengan `POST /api/media`.

1. Route mencocokkan URL dan method ke `MediaController@store`.
2. Laravel menjalankan `StoreMediaRequest`.
3. Jika input tidak valid, controller tidak dijalankan dan Laravel mengirim **422** beserta detail error.
4. Jika valid, controller memanggil `Media::create(...)`.
5. Eloquent menyimpan baris ke tabel `media`.
6. `MediaResource` membentuk response JSON dengan status **201 Created**.

Prinsip yang sama dipakai endpoint lain: route menerima request, request divalidasi jika ada input, controller menjalankan logika, model berinteraksi dengan database, lalu resource menyusun hasil.

## 5. CRUD media

| Method | Endpoint | Controller | Hasil umum |
| --- | --- | --- | --- |
| GET | `/api/media` | `index` | Daftar media, 200 |
| GET | `/api/media/{media}` | `show` | Detail media, 200 |
| POST | `/api/media` | `store` | Media baru, 201 |
| PATCH | `/api/media/{media}` | `update` | Media diperbarui, 200 |
| DELETE | `/api/media/{media}` | `destroy` | Tidak ada body, 204 |

`Route::apiResource()` mendaftarkan route CRUD tanpa route halaman HTML. Route binding mengambil media berdasarkan ID; jika tidak ada, Laravel merespons **404**. Nama parameter route dibuat `media` agar cocok dengan parameter model `$media` di controller.

### Membuat media

Request contoh:

```http
POST /api/media
Content-Type: application/json
```

```json
{
  "title": "Media Contoh",
  "type": "anime",
  "genre": "Adventure",
  "rating": 8.5,
  "release_year": 2025,
  "total_episodes": 12,
  "studio": "Northstar Studio"
}
```

`title` wajib dan unik; `type` wajib bernilai `anime` atau `manga`; rating harus berada pada rentang 0–10. Untuk manga, field yang relevan antara lain `total_chapters` dan `author`.

`$fillable` pada model `Media` adalah daftar field yang diizinkan saat mass assignment seperti `Media::create($validatedData)`. Ini mencegah field yang tidak diizinkan ikut ditulis dari input request.

### Mencari media

```http
GET /api/media?search=contoh
```

Controller memfilter kolom `title` jika query `search` diberikan. Input query tersebut diperiksa oleh `IndexMediaRequest`.

## 6. Form Request dan status error

Form Request memisahkan validasi dari controller:

- `StoreMediaRequest`: validasi saat membuat media.
- `UpdateMediaRequest`: validasi field yang dikirim saat memperbarui media, dan mengabaikan judul media itu sendiri saat mengecek keunikan.
- `AddMediaToCollectionRequest`: memastikan `media_id` wajib dan merujuk media yang ada.
- `IndexMediaRequest`: memastikan `search` berupa teks yang valid.

Laravel otomatis merespons **422 Unprocessable Entity** saat validasi gagal. Contohnya judul kosong, judul duplikat, atau `media_id` yang tidak ditemukan pada body request.

## 7. API Resource dan eager loading

Resource adalah lapisan yang memilih field apa yang boleh dikirim ke klien. Contohnya, `MediaResource` mengirim `id`, `title`, `type`, dan atribut media lain; ia tidak mengirim seluruh atribut internal model secara otomatis.

```php
'users' => UserResource::collection($this->whenLoaded('users')),
```

`whenLoaded` hanya menyertakan relasi bila controller memang sudah memuatnya. Dengan begitu bentuk response konsisten dan query relasi tidak berjalan tanpa kebutuhan.

Contoh eager loading yang digunakan:

- Detail media memuat `users`.
- Daftar/detail user memuat `media`.
- Detail koleksi user memuat `media`.

Eager loading mengambil relasi dengan query terencana, alih-alih menjalankan query baru untuk setiap item satu per satu (masalah N+1).

## 8. Custom action koleksi

Endpoint custom mengubah relasi pivot, bukan membuat media baru:

| Method | Endpoint | Tujuan |
| --- | --- | --- |
| GET | `/api/users/{user}/collection` | Melihat koleksi user |
| POST | `/api/users/{user}/collection` | Menambahkan media |
| DELETE | `/api/users/{user}/collection/{media}` | Menghapus media dari koleksi |

Body `POST`:

```json
{
  "media_id": 1
}
```

Alur tambah: validasi ID media → mulai transaksi → kunci user untuk perubahan → cek apakah pasangan user-media sudah ada → panggil `attach()` jika belum → kirim user beserta koleksinya. Penambahan duplikat menghasilkan **409 Conflict**.

Alur hapus: pastikan pasangan user-media ada → panggil `detach()` → kirim **204 No Content**. Jika media bukan bagian koleksi user, API merespons **404**.

Transaksi mengelompokkan pengecekan dan perubahan agar operasi tidak setengah jalan jika terjadi error.

## 9. Status HTTP yang harus bisa dijelaskan

| Status | Makna pada project |
| ---: | --- |
| 200 | GET berhasil atau PATCH berhasil |
| 201 | Media dibuat atau media berhasil ditambahkan ke koleksi |
| 204 | Media dihapus atau relasi koleksi dihapus; tidak ada body |
| 404 | ID route tidak ditemukan atau media bukan anggota koleksi |
| 409 | Media sudah ada di koleksi user yang sama |
| 422 | Input tidak lolos validasi, termasuk `media_id` body yang tidak ada |

Perbedaan penting: `media_id` yang tidak ada di **body POST koleksi** gagal pada validasi dan menghasilkan 422; ID yang tidak ada di **URL route binding** biasanya menghasilkan 404.

## 10. Urutan demo Postman

1. Jalankan server dengan `php artisan serve`.
2. Impor `FlipPlay.postman_collection.json`.
3. Jalankan collection berurutan. Request awal mengambil ID user demo.
4. Buat media dan pastikan response 201.
5. Cari judul media, lalu buka detailnya.
6. PATCH media dan pastikan perubahan terlihat.
7. Tambahkan media ke koleksi user dan lihat koleksi tersebut.
8. Ulangi penambahan yang sama: harus mendapat 409.
9. Hapus media dari koleksi: harus mendapat 204.
10. Kirim judul kosong: harus mendapat 422.
11. Hapus media dan pastikan request detail berikutnya mendapat 404.

Base URL collection adalah `http://127.0.0.1:8000/api`. Jika Postman tidak dapat terhubung, pastikan Laravel server masih berjalan.

## 11. Tes otomatis

```bash
php artisan test
```

Tes feature memeriksa CRUD, title required/unique, update tanpa menolak judul sendiri, pencarian, relasi user-media, custom collection, duplicate conflict, dan validasi ID. Tes otomatis memastikan logika berfungsi; pengujian Postman tetap perlu dilakukan untuk bukti demo.

## 12. Pertanyaan latihan dan jawaban inti

**Mengapa ada tabel pivot?**  
Karena user dan media memiliki relasi many-to-many; setiap pasangan disimpan di `media_user`.

**Apa fungsi `belongsToMany`?**  
Memberi Eloquent cara membaca dan mengubah relasi melalui pivot, termasuk operasi `attach` dan `detach`.

**Mengapa perlu Form Request?**  
Memusatkan aturan validasi dan menolak input buruk sebelum logika controller dijalankan.

**Apa manfaat API Resource?**  
Mengontrol field response dan menjaga format JSON tidak bergantung langsung pada seluruh atribut model.

**Apa perbedaan `attach` dan `detach`?**  
`attach` menambah pasangan user-media pada pivot; `detach` menghapus pasangan tersebut.

**Mengapa duplikat mengembalikan 409, bukan 422?**  
Inputnya valid dan medianya ada, tetapi operasi bertentangan dengan keadaan koleksi saat ini karena relasinya sudah tercatat.

**Bagaimana membuktikan endpoint sudah terdaftar?**  
Jalankan `php artisan route:list --path=api`.

## 13. Perintah ringkas

```bash
php artisan migrate --seed
php artisan route:list --path=api
php artisan serve
php artisan test
```

Gunakan [README.md](README.md) untuk petunjuk instalasi singkat dan [FlipPlay.postman_collection.json](FlipPlay.postman_collection.json) untuk menjalankan request demo.
