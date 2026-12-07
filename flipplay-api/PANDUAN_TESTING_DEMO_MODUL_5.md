# Panduan Testing Demo Modul 5 — FlipPlay API

Panduan ini memetakan pengujian ke setiap komponen rubrik **Demo (80%)**. Pengujian utama dilakukan melalui Postman dengan Bearer Token; tes otomatis Laravel dipakai sebagai pemeriksaan tambahan. Rubrik Codelab (10%) dan pemahaman saat tanya jawab (10%) tidak dibahas sebagai bagian dari daftar tes API ini.

## 1. Persiapan sebelum demo

Jalankan perintah dari folder `flipplay-api`:

```bash
composer install
```

Pastikan `.env` menggunakan database proyek, lalu siapkan JWT, database, dan storage publik:

```bash
php artisan jwt:secret
php artisan migrate --seed
php artisan storage:link
```

> `migrate:fresh` akan menghapus seluruh tabel/data database aktif. Jangan gunakan pada database yang berisi data yang ingin dipertahankan.

Pastikan `.env` memiliki URL server yang benar agar `poster_url` dapat dibuka. Untuk server default Laravel:

```dotenv
APP_URL=http://127.0.0.1:8000
CORS_ALLOWED_ORIGINS=http://localhost:5500,http://127.0.0.1:5500
```

Mulai server:

```bash
php artisan serve
```

API menggunakan `http://127.0.0.1:8000/api`. Import `FlipPlay.postman_collection.json` ke Postman. Atur collection variable `base_url` ke alamat di atas dan `password` ke password demo yang akan digunakan.

### Menyiapkan akun dengan role berbeda

1. Jalankan request **Authentication → Register user**. Akun selalu dibuat sebagai `user`; response menyimpan token dan ID di collection variables.
2. Jalankan **Public media → User cannot access Creator Studio** sebelum mempromosikan akun. Hasilnya harus `403 Forbidden`.
3. Di **Creator Studio**, jalankan **Register creator candidate**. Catat collection variable `creator_email`.
4. Buka Tinker dari terminal:

   ```bash
   php artisan tinker
   ```

   ```php
   App\Models\User::where('email', 'creator+EMAIL_DARI_POSTMAN@example.test')->firstOrFail()->update(['role' => 'creator']);
   ```

   Ganti teks email dengan nilai tepat pada collection variable `creator_email` (contoh nilainya berbentuk `creator+...@example.test`).
5. Jalankan request **Login as creator**. Pastikan token yang baru diterbitkan tersimpan dan response menunjukkan `user.role = creator`.

Role creator tidak boleh diberikan melalui body registrasi. Request login ulang setelah perubahan role memudahkan demonstrasi alur dan memastikan token Bearer yang digunakan berasal dari akun yang benar.

## 2. Urutan pengujian Postman

Jalankan request per bagian, bukan seluruh collection sekaligus: pemberian role creator melalui Tinker adalah langkah manual di antara request.

1. **Authentication** — registrasi, login, `/me`, route terlindungi tanpa token, dan kredensial salah.
2. **Public media** — katalog publik, CORS preflight, lalu pembuktian user biasa ditolak dari Creator Studio.
3. **User collection** — gunakan `user_token` dan `user_id` dari registrasi; `media_id` diisi oleh request katalog dari data seeder.
4. **Creator Studio** — daftarkan creator candidate, berhenti untuk memberi role di Tinker, login creator, lalu tes CRUD dan upload.
5. Jalankan **Logout and invalidate JWT** terakhir; request berikutnya **Use logged-out token** harus menerima `401`.

Postman collection memiliki test script yang memeriksa status response dan menyimpan token/ID ke collection variables. Periksa tab **Test Results** untuk memastikan assertion pada request yang dijalankan lulus.

## 3. Skenario berdasarkan rubrik Demo

| Rubrik | Bobot | Langkah pengujian | Hasil yang harus terlihat |
| --- | ---: | --- | --- |
| Autentikasi JWT | 15% | Register atau login, salin `access_token`, lalu gunakan sebagai `Authorization: Bearer <token>` pada `/api/me`. Logout, kemudian ulangi `/api/me` dengan token yang sama. | Token berupa JWT; `/me` mengembalikan identitas akun; logout sukses; token yang sudah logout ditolak dengan `401`. |
| Empat endpoint wajib | 10% | Uji `POST /api/register`, `POST /api/login`, `POST /api/logout`, dan `GET /api/me`. Untuk me/logout sertakan Bearer Token. | Register `201`; login `200`; logout `200`; `/me` `200` saat token valid dan `401` tanpa token/token yang sudah invalid. |
| Role-based authorization | 15% | Gunakan token role `user` untuk membuka Creator Studio, lalu gunakan token akun `creator` untuk endpoint yang sama. Sertakan percobaan mengirim `"role":"creator"` saat registrasi. | User menerima `403`; creator diizinkan; pendaftaran tetap menghasilkan role `user`, meskipun body mencoba mengirim role creator. |
| Middleware | 10% | Akses route terlindungi tanpa token, dengan token tidak valid, serta dengan token valid tetapi role tidak sesuai. Periksa route yang didefinisikan pada `routes/api.php` dan alias role pada `bootstrap/app.php`. | Token hilang/tidak valid menghasilkan `401`; role tidak sesuai menghasilkan `403`; request creator yang valid diteruskan ke controller. |
| Route publik dan terlindungi | 5% | Tanpa token, panggil `GET /api/media`; lalu panggil `GET /api/me` atau `POST /api/media`. | Katalog dapat dibaca publik (`200`); route protected tidak dapat dipakai tanpa login (`401`). |
| Creator Studio | 15% | Setelah login sebagai creator, jalankan list, create, detail, update, dan delete pada `/api/creator/studio/media`. Coba create/update/delete menggunakan token user untuk pembanding. | Creator dapat melakukan CRUD dengan status normal `200/201/204`; user ditolak `403`. Sesudah delete, detail media menjadi `404`. |
| File upload | 5% | Pada `POST /api/creator/studio/media/{media}/poster`, pilih form-data key `poster` bertipe **File**. Uji satu gambar JPG/PNG/WebP valid, GIF, dan gambar lebih dari 5 MB. | Upload valid `200` dan response memiliki `poster_url`; GIF dan file terlalu besar ditolak `422`; URL yang diterima dapat dibuka dan file berada di public storage. |
| Pengujian API di Postman | 5% | Jalankan folder-folder koleksi sesuai urutan di atas dan periksa status response serta tab **Test Results**. | Bukti request/response mencakup auth, route public/protected, role, CRUD Creator Studio, upload valid/tidak valid, dan Bearer Token. Test script yang tersedia lulus. |

### Endpoint utama untuk pengujian

| Method | Path | Akses |
| --- | --- | --- |
| `POST` | `/api/register` | Publik |
| `POST` | `/api/login` | Publik |
| `POST` | `/api/logout` | JWT valid |
| `GET` | `/api/me` | JWT valid |
| `GET` | `/api/media` | Publik |
| `GET` | `/api/media/{media}` | Publik |
| `GET/POST/PUT/PATCH/DELETE` | `/api/creator/studio/media[/{media}]` | JWT + role `creator` |
| `POST` | `/api/creator/studio/media/{media}/poster` | JWT + role `creator` |
| `GET/POST/DELETE` | `/api/users/{user}/collection[/{media}]` | JWT pemilik koleksi |

## 4. Detail body request

### Registrasi

`POST /api/register`, body JSON:

```json
{
  "name": "Postman Member",
  "email": "member@example.test",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "role": "creator"
}
```

Field `role` yang dicoba di atas harus diabaikan: response tetap menyatakan `user.role` sebagai `user`. Password harus dikonfirmasi dan minimal 8 karakter.

### Login dan Bearer Token

`POST /api/login`, body JSON:

```json
{
  "email": "member@example.test",
  "password": "Password123!"
}
```

Salin nilai `access_token` dari response bila tidak memakai collection variable otomatis. Di Postman, pilih **Authorization → Bearer Token**, lalu masukkan token tersebut. Jangan kirim password di request selain login.

### Create media (Creator Studio)

`POST /api/creator/studio/media`, Authorization Bearer Token, body JSON:

```json
{
  "title": "Postman Demo Media",
  "type": "anime",
  "genre": "Adventure",
  "rating": 8.5,
  "release_year": 2025,
  "total_episodes": 12,
  "studio": "Northstar Studio"
}
```

Simpan `data.id` dari response untuk request detail, update, delete, dan upload poster. Judul harus unik; buat judul berbeda bila request dijalankan ulang.

### Upload poster

Atur method ke `POST`, Authorization ke Bearer Token creator, dan Body ke **form-data**:

| Key | Type | Value |
| --- | --- | --- |
| `poster` | File | Pilih file gambar dari komputer |

URL: `/api/creator/studio/media/{media}/poster`. Jangan menambahkan header `Content-Type` sendiri; Postman akan menyetel multipart boundary. Ukuran maksimal 5 MB dan format JPG/JPEG, PNG, atau WebP.

## 5. Bukti demo yang disarankan

Siapkan bukti berikut agar penilaian dapat mengikuti hasil pengujian:

- Response register/login yang menampilkan `access_token`, `token_type`, dan role akun.
- `/me` sukses dengan Bearer Token, lalu response `401` setelah logout.
- Katalog publik berhasil tanpa token; endpoint protected tanpa token menghasilkan `401`.
- Token role `user` mendapat `403` di Creator Studio, sedangkan creator berhasil CRUD.
- Response upload dengan `poster_url`, lalu buka URL itu di browser; tunjukkan juga hasil penolakan GIF/file >5 MB (`422`).
- Tab **Test Results** Postman dan koleksi yang sudah diimpor.
- Tes otomatis sebagai bukti tambahan:

  ```bash
  php artisan test
  ```

- Daftar route untuk membantu menjelaskan implementasi:

  ```bash
  php artisan route:list --path=api
  ```

Jangan tampilkan atau membagikan nilai `JWT_SECRET`, isi `.env`, atau kredensial database. Gunakan akun demo dan data fiktif saat presentasi.

## 6. Pemecahan masalah cepat

| Gejala | Pemeriksaan |
| --- | --- |
| Login menghasilkan error karena secret JWT belum tersedia | Jalankan `php artisan jwt:secret`, lalu ulangi login. |
| `401 Unauthorized` | Pastikan header `Authorization: Bearer ...` tidak kosong, token belum kedaluwarsa, dan token belum logout. |
| `403 Forbidden` di Creator Studio | Pastikan akun sudah memiliki `role=creator`, lalu login dan gunakan token akun tersebut. Role tidak bisa diubah dari body request. |
| Upload menghasilkan `422` | Periksa nama field harus `poster`, format gambar didukung, dan ukuran maksimal 5 MB. |
| URL poster `404` atau host salah | Jalankan `php artisan storage:link`; pastikan `APP_URL` menunjuk host dan port Laravel yang aktif. |
| CORS preflight gagal | Pastikan origin frontend tepat ada di `CORS_ALLOWED_ORIGINS`, termasuk skema dan port, lalu bersihkan config cache dengan `php artisan config:clear`. |
