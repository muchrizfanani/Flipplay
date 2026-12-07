# Langkah Testing Manual Postman — FlipPlay Modul 5

Panduan ini meminta kamu **membuat dan mengirim setiap request sendiri di Postman**. Tidak perlu mengimpor `FlipPlay.postman_collection.json` atau memakai script. Setelah login, salin token dari response secara manual ke Authorization Bearer Token atau ke variable Environment.

## 1. Jalankan API

Buka terminal di folder `flipplay-api`. Pastikan `.env` tersedia dan menunjuk database yang benar. Jika `.env` belum ada, salin dari `.env.example` terlebih dahulu; jangan menimpa `.env` yang sudah berisi konfigurasi lokal.

```bash
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Server default tersedia di `http://127.0.0.1:8000`; base URL API adalah `http://127.0.0.1:8000/api`. Pastikan `APP_URL` di `.env` sesuai alamat server agar URL poster benar.

> Hati-hati dengan `php artisan migrate:fresh`: perintah itu menghapus seluruh tabel dan data pada database aktif.

## 2. Buat environment Postman

1. Di Postman, buat **Environment** baru, misalnya `FlipPlay Local`.
2. Tambahkan variable berikut. Isi nilai awal token dan ID dengan kosong.

   | Variable | Nilai awal/contoh |
   | --- | --- |
   | `base_url` | `http://127.0.0.1:8000/api` |
   | `user_token` | kosong; isi manual dengan token hasil login user |
   | `creator_token` | kosong; isi manual dengan token hasil login creator |
   | `user_email` | email unik, misalnya `member.manual@example.test`; ganti jika mengulang registrasi |
   | `creator_email` | email unik, misalnya `creator.manual@example.test`; ganti jika mengulang registrasi |
   | `password` | password tes, minimal 8 karakter |
   | `user_id` | kosong; isi manual dari response register |
   | `media_id` | kosong; isi manual dari response katalog atau Create |

3. Simpan environment dan **aktifkan** lewat pemilih environment di kanan atas Postman.
4. Buat collection/folder baru sendiri jika ingin mengelompokkan request; jangan import collection proyek. Request manual boleh dibuat di bawah collection buatanmu atau sebagai request tersimpan biasa, karena token menggunakan Environment variable.
5. Untuk request yang memerlukan login, pilih **Authorization → Bearer Token**. Tempel token yang didapat dari response, atau isi field Token dengan `{{user_token}}`/`{{creator_token}}` setelah kamu memasukkan nilainya sendiri ke Environment. Jangan menambahkan teks `Bearer ` di field Token; Postman yang menambahkannya.

## 3. Buat request autentikasi dan salin token manual

### A. Registrasi user

1. Buat request baru bernama `Register user`.
2. Method dan URL:
   ```text
   POST {{base_url}}/register
   ```
3. Pilih **Authorization → No Auth**.
4. Pilih **Body → raw → JSON**, lalu isi:
   ```json
   {
     "name": "Manual Postman User",
     "email": "{{user_email}}",
     "password": "{{password}}",
     "password_confirmation": "{{password}}",
     "role": "creator"
   }
   ```
   `role` sengaja dicoba untuk membuktikan bahwa pendaftaran publik tidak bisa memberi hak creator.
5. Klik **Send**. Pastikan status `201` dan role pada response adalah `user`, meskipun body mengirim `"role": "creator"`.
6. Pada response JSON, salin nilai `access_token`. Buka Environment aktif, tempel ke `user_token`, lalu simpan. Salin nilai `user.id` ke variable `user_id` dengan cara yang sama.

### B. Login user

1. Buat request `Login user`: `POST {{base_url}}/login`, **No Auth**, Body raw JSON:
   ```json
   {
     "email": "{{user_email}}",
     "password": "{{password}}"
   }
   ```
2. Klik **Send** dan pastikan `200`. Jika kamu login ulang, salin `access_token` yang baru dan ganti nilai `user_token` di Environment.

### C. Periksa `/me`

1. Buat `Get current user`: `GET {{base_url}}/me`.
2. Pilih **Authorization → Bearer Token**, isi Token dengan `{{user_token}}`.
3. Klik **Send**. Harus mendapat `200`; identitas dan `data.role` harus sesuai dengan user.

## 4. Buktikan route publik, route terlindungi, dan middleware

Pertama, buat `Katalog publik`: `GET {{base_url}}/media`, set **Authorization → No Auth**, lalu klik **Send**. Dari response, salin `data[0].id` ke variable `media_id` di Environment, lalu simpan.

Kemudian buat dan kirim request berikut satu per satu:

Untuk request route terlindungi yang diuji tanpa token atau dengan token palsu (misalnya `/me`), tambahkan header `Accept: application/json` di tab **Headers**. Header ini meminta respons API dalam JSON, sehingga Postman menerima `401` alih-alih Laravel mencoba redirect ke halaman login web.

| Request | Method dan URL | Authorization | Hasil |
| --- | --- | --- | --- |
| Katalog publik | `GET {{base_url}}/media` | No Auth | `200` |
| Detail media publik | `GET {{base_url}}/media/{{media_id}}` | No Auth | `200` |
| `/me` tanpa token | `GET {{base_url}}/me` | No Auth | `401` |
| `/me` dengan token palsu | `GET {{base_url}}/me` | Bearer Token `invalid-token` | `401` |
| Buat media lama tanpa login | `POST {{base_url}}/media` | No Auth | `401` |
| Buka Creator Studio sebagai user | `GET {{base_url}}/creator/studio/media` | Bearer Token `{{user_token}}` | `403` |
| Buat media sebagai user | `POST {{base_url}}/creator/studio/media` | Bearer Token `{{user_token}}` | `403` |
| Update media sebagai user | `PATCH {{base_url}}/creator/studio/media/{{media_id}}` | Bearer Token `{{user_token}}` | `403` |
| Hapus media sebagai user | `DELETE {{base_url}}/creator/studio/media/{{media_id}}` | Bearer Token `{{user_token}}` | `403` |

Untuk request `POST` dan `PATCH`, pilih **Body → raw → JSON** dan gunakan body valid supaya respons berasal dari penolakan akses, bukan validasi input. Contoh:

```json
{
  "title": "Media Ditolak",
  "type": "anime"
}
```

Token valid tetapi role salah menghasilkan `403`; token tidak ada atau palsu menghasilkan `401`.

## 5. Tes koleksi milik user

Gunakan `user_token` dan `user_id` dari registrasi:

1. Buat request tambah item: `POST {{base_url}}/users/{{user_id}}/collection`; Authorization Bearer Token `{{user_token}}`; Body JSON:
   ```json
   {
     "media_id": {{media_id}}
   }
   ```
   Hasil pertama `201`; jika sudah pernah ditambahkan, `409`.
2. Buat request lihat item: `GET {{base_url}}/users/{{user_id}}/collection`, Authorization Bearer Token `{{user_token}}`; hasil `200`.
3. Buat request hapus item: `DELETE {{base_url}}/users/{{user_id}}/collection/{{media_id}}`, Authorization Bearer Token `{{user_token}}`; hasil `204`.
4. Untuk membuktikan ownership, ganti `{{user_id}}` dengan ID akun lain. Request harus ditolak `403`.

## 6. Buat dan aktifkan akun creator

Role creator diberikan secara administratif, bukan dari body registrasi.

1. Buat request `Register creator candidate`: `POST {{base_url}}/register`, **No Auth**, Body raw JSON:
   ```json
   {
     "name": "Manual Postman Creator",
     "email": "{{creator_email}}",
     "password": "{{password}}",
     "password_confirmation": "{{password}}"
   }
   ```
2. Klik **Send**, pastikan `201` dan role masih `user`.
3. Buka terminal di folder `flipplay-api`, lalu jalankan:
   ```bash
   php artisan tinker
   ```
4. Di prompt Tinker, set role akun berdasarkan email `creator_email`:
   ```php
   $user = App\Models\User::where('email', 'creator.manual@example.test')->firstOrFail();
   $user->update(['role' => 'creator']);
   ```
   Ganti email contoh dengan nilai `creator_email` pada Environment Postman. Keluar dari Tinker dengan `exit`.
5. Buat request `Login creator`: `POST {{base_url}}/login`, **No Auth**, Body:
   ```json
   {
     "email": "{{creator_email}}",
     "password": "{{password}}"
   }
   ```
6. Klik **Send**, pastikan response `200` dan `user.role` adalah `creator`. Salin `access_token` dari response ke variable `creator_token` di Environment, lalu simpan. `user_token` tetap tersedia untuk skenario user biasa.

## 7. Tes Creator Studio CRUD

Semua request berikut memakai **Authorization → Bearer Token → `{{creator_token}}`** setelah Login creator.

| Urutan | Method dan URL | Body | Hasil |
| --- | --- | --- | --- |
| Daftar | `GET {{base_url}}/creator/studio/media` | — | `200` |
| Create | `POST {{base_url}}/creator/studio/media` | JSON di bawah | `201` |
| Detail | `GET {{base_url}}/creator/studio/media/{{media_id}}` | — | `200` |
| Update | `PATCH {{base_url}}/creator/studio/media/{{media_id}}` | `{"genre":"Fantasy Updated"}` | `200` |
| Delete | `DELETE {{base_url}}/creator/studio/media/{{media_id}}` | — | `204` |
| Cek setelah delete | `GET {{base_url}}/creator/studio/media/{{media_id}}` | — | `404` |

Body create:

```json
{
  "title": "Manual Postman Demo Media",
  "type": "anime",
  "genre": "Adventure",
  "rating": 8.5,
  "release_year": 2025,
  "total_episodes": 12,
  "studio": "Northstar Studio"
}
```

Setelah request Create menghasilkan `201`, salin `data.id` dari response ke variable `media_id` pada Environment. Pastikan langkah ini dilakukan sebelum request Detail, Update, Delete, dan Upload poster. Judul media harus unik; ubah judul jika Create dijalankan lebih dari sekali.

## 8. Tes upload poster

1. Buat request `Upload poster`: `POST {{base_url}}/creator/studio/media/{{media_id}}/poster`.
2. Authorization: Bearer Token `{{creator_token}}`.
3. Pilih **Body → form-data**. Tambahkan key `poster`, ubah tipenya ke **File**, lalu pilih gambar JPG/JPEG, PNG, atau WebP berukuran maksimal 5 MB.
4. Jangan menambahkan header `Content-Type` secara manual; Postman perlu mengisi multipart boundary.
5. Klik **Send**. Response harus `200` dan `data.poster_url` berisi URL. Buka URL itu di browser untuk membuktikan file dapat diakses.
6. Ulangi request dengan GIF, lalu dengan gambar lebih besar dari 5 MB. Keduanya harus mendapat `422`.

## 9. Tes CORS bila frontend beda origin

Buat request `OPTIONS {{base_url}}/me` dengan **No Auth** dan header:

```text
Origin: http://localhost:5500
Access-Control-Request-Method: GET
Access-Control-Request-Headers: authorization,content-type
```

Hasil yang diharapkan `204`, `Access-Control-Allow-Origin: http://localhost:5500`, dan header `Authorization` diizinkan. Jika frontend menggunakan origin lain, tambahkan origin tepat (termasuk port) ke `CORS_ALLOWED_ORIGINS` di `.env`.

## 10. Logout dan hasil status

1. Sebelum menghapus variable, buat `Logout`: `POST {{base_url}}/logout`, Bearer Token `{{creator_token}}`. Hasil `200`.
2. Ulangi `GET {{base_url}}/me` dengan Bearer Token `{{creator_token}}`. Hasil `401` karena token telah diinvalidasi.

Ringkasan status:

| Status | Makna pada demo |
| ---: | --- |
| `200` | Baca, login, update, upload, atau operasi berhasil |
| `201` | Registrasi atau media berhasil dibuat |
| `204` | Media/anggota koleksi berhasil dihapus |
| `401` | Token tidak ada, palsu, kedaluwarsa, atau sudah logout |
| `403` | User login tetapi tidak memiliki role/ownership yang diperlukan |
| `404` | ID resource tidak ditemukan |
| `409` | Media sudah ada dalam koleksi user |
| `422` | Body/file tidak lolos validasi |

## 11. Pemetaan ke rubrik Demo (80%)

| Bobot | Bukti manual yang perlu ditunjukkan |
| ---: | --- |
| JWT authentication — 15% | Token dari response register/login disalin manual ke Bearer Token/Environment; `/me` berhasil; logout menginvalidasi token. |
| Empat endpoint wajib — 10% | Register, login, logout, dan `/me` diuji dengan status yang benar. |
| Role-based authorization — 15% | Token user mendapat `403`; creator mendapat akses; field role pada registrasi publik tidak menaikkan hak. |
| Middleware — 10% | Tunjukkan hasil `401` tanpa/token palsu dan `403` ketika role salah. |
| Route public/protected — 5% | `GET /media` berhasil tanpa login, sedangkan `/me` dan operasi tulis tidak. |
| Creator Studio — 15% | Creator berhasil list/detail/create/update/delete; user biasa ditolak. |
| File upload — 5% | Upload poster valid menghasilkan URL publik; GIF/file di atas batas mendapat `422`. |
| Pengujian Postman — 5% | Tunjukkan request yang dibuat manual, Bearer Token yang diisi dari token hasil login, response, dan status. |

Codelab (10%) dan penilaian pemahaman (10%) merupakan komponen rubrik terpisah dari tes API ini. Untuk melihat daftar endpoint atau tes otomatis tambahan:

```bash
php artisan route:list --path=api
php artisan test
```

Jangan tampilkan `JWT_SECRET`, isi `.env`, atau kredensial database saat demo.
