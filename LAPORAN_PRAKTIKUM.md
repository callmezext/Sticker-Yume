# Laporan Praktikum API: YUME GATEWAY

## Identitas Praktikan

| Field | Keterangan |
| --- | --- |
| Nama Lengkap | `[NAMA LENGKAP]` |
| NIM | `[NIM]` |
| Kelas | `[KELAS]` |
| Mata Kuliah | `[MATA KULIAH]` |
| Dosen / Asisten | `[DOSEN / ASISTEN]` |
| Repository GitHub | https://github.com/callmezext/YUME-API |

---

## 1. Deskripsi Proyek dan Arsitektur

**YUME GATEWAY** adalah proyek praktikum REST API manajemen blog yang dibangun dengan **Laravel 13** (PHP 8.3), **Laravel Sanctum v4**, **Pest v4**, serta antarmuka klien web responsif berbasis **Blade + Alpine.js v3 + Tailwind CSS v4 + Vite 8**.

Seluruh fitur utama yang dipersyaratkan pada praktikum telah diimplementasikan dan diuji secara otomatis maupun interaktif:
1. **Authentikasi** berbasis Personal Access Token (Bearer Token) melalui Laravel Sanctum.
2. **Otorisasi** berlapis menggunakan Sanctum Token Abilities dan validasi kepemilikan resource (`BlogOwnership` dan `EnsureOwnerTrait`).
3. **CRUD (BREAD)** lengkap untuk entitas `Blog` beserta fitur filter kepemilikan (`?mine=1`) dan pencarian (`?q=`).
4. **Validation** terstruktur melalui kelas Laravel Form Request (`RegisterRequest`, `LoginRequest`, `StoreBlogRequest`, `UpdateBlogRequest`).
5. **Integration Testing (Feature Tests)** untuk autentikasi, otorisasi, validasi, dan operasi CRUD.
6. **Unit Testing** untuk logika murni kepemilikan blog dan pemetaan ability token.

---

## 2. Daftar Endpoint API

| Method | Endpoint | Middleware / Ability | Deskripsi |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Publik | Mendaftarkan pengguna baru |
| `POST` | `/api/login` | Publik | Login dan menerbitkan Bearer token sesuai `mode` |
| `GET` | `/api/profile` | `auth:sanctum` | Mengambil data profil user dan daftar ability aktif |
| `POST` | `/api/logout` | `auth:sanctum` | Mencabut token aktif dari database |
| `GET` | `/api/blogs` | `auth:sanctum`, `abilities:blogs:read` | Menampilkan daftar blog (mendukung `?mine=1` dan `?q=`) |
| `POST` | `/api/blogs` | `auth:sanctum`, `abilities:blogs:create` | Menambahkan blog baru dengan `user_id` pemilik otomatis |
| `GET` | `/api/blog/{id}` | `auth:sanctum`, `abilities:blogs:read` | Menampilkan detail blog (khusus pemilik) |
| `PUT` | `/api/blog/{id}` | `auth:sanctum`, `abilities:blogs:update` | Memperbarui judul dan isi blog (khusus pemilik) |
| `DELETE` | `/api/blog/{id}` | `auth:sanctum`, `abilities:blogs:delete` | Menghapus blog (khusus pemilik) |

Dokumentasi OpenAPI interaktif juga tersedia pada route `/docs/api` melalui paket `dedoc/scramble`.

---

## 3. Implementasi 6 Komponen Wajib

### 3.1 Authentikasi

Implementasi berada di `app/Http/Controllers/Api/AuthController.php`:
- **Register (`POST /api/register`):** memvalidasi nama, email unik, dan password terkonfirmasi, lalu melakukan hashing dengan `Hash::make()` sebelum menyimpan ke tabel `users` (HTTP `201 Created`).
- **Login (`POST /api/login`):** mencocokkan email dan hash password. Jika valid, sistem memetakan parameter `mode` (`read`, `edit`, `delete`, `manage`) ke daftar Sanctum abilities melalui `TokenAbilityResolver::resolve()` dan menerbitkan Bearer token.
- **Profile (`GET /api/profile`):** mengembalikan identitas pengguna terautentikasi beserta daftar abilities token aktif.
- **Logout (`POST /api/logout`):** menghapus token yang sedang digunakan lewat `$request->user()->currentAccessToken()?->delete()`.

Contoh response `POST /api/login`:
```json
{
  "token_type": "Bearer",
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
  "mode": "manage",
  "abilities": [
    "blogs:read",
    "blogs:create",
    "blogs:update",
    "blogs:delete"
  ],
  "user": {
    "id": 1,
    "name": "Rina Pratama",
    "email": "rina@example.test"
  }
}
```

### 3.2 Otorisasi

Otorisasi diterapkan dalam dua lapis:
1. **Lapis Token Abilities (`routes/api.php` dan `bootstrap/app.php`):**
   - Alias middleware `abilities` diarahkan ke `Laravel\Sanctum\Http\Middleware\CheckAbilities`.
   - Setiap endpoint CRUD mensyaratkan ability spesifik (`blogs:read`, `blogs:create`, `blogs:update`, `blogs:delete`). Permintaan dengan token tanpa ability yang sesuai akan ditolak dengan HTTP `403 Forbidden`.
   - Pemetaan mode ke abilities dikelola oleh `app/Support/TokenAbilityResolver.php`:
     - `read`: `['blogs:read']`
     - `edit`: `['blogs:read', 'blogs:update']`
     - `delete`: `['blogs:read', 'blogs:delete']`
     - `manage`: `['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']`
2. **Lapis Kepemilikan Resource (`app/Trait/EnsureOwnerTrait.php` dan `app/Support/BlogOwnership.php`):**
   - Pada aksi `read`, `edit`, dan `delete`, controller memanggil `$this->ensureOwner($request, $blog)`.
   - Jika `$blog->user_id !== $request->user()->id`, sistem langsung menghentikan eksekusi dengan HTTP `403 Forbidden` dan pesan `"Blog ini hanya dapat diakses oleh pemiliknya."`.

### 3.3 CRUD (BREAD)

Implementasi berada di `app/Http/Controllers/Api/BlogController.php` dan model `app/Models/Blog.php`:
- **Browse (`GET /api/blogs`):** mengambil daftar blog terbaru dengan eager loading `user:id,name`, penanda `is_owner`, filter `?mine=1`, dan pencarian `?q=`.
- **Add (`POST /api/blogs`):** membuat blog baru dan mengikat `user_id` secara otomatis ke `$request->user()->id` (HTTP `201 Created`).
- **Read (`GET /api/blog/{id}`):** menampilkan detail satu blog milik user atau `404 Not Found` bila ID tidak ada.
- **Edit (`PUT /api/blog/{id}`):** memperbarui `title` dan `content` blog milik user dan mengembalikan data terbaru.
- **Delete (`DELETE /api/blog/{id}`):** menghapus entri blog milik user dari database.

### 3.4 Validation

Seluruh validasi dipisahkan ke kelas Form Request di `app/Http/Requests/Api/`:
- `RegisterRequest`: `name` (`required|string|min:2|max:255`), `email` (`required|email|max:255|unique:users,email`), `password` (`required|string|min:8|confirmed`).
- `LoginRequest`: `email` (`required|email`), `password` (`required|string`), `mode` (`nullable|string|in:read,edit,delete,manage`). Validasi `mode` ini mencegah galat 500 apabila klien mengirim mode yang tidak dikenal.
- `StoreBlogRequest` & `UpdateBlogRequest`: `title` (`required|string|min:3|max:160`), `content` (`required|string|min:5`).

Setiap kegagalan validasi pada prefix `/api/*` otomatis mengembalikan JSON HTTP `422 Unprocessable Content` berisi detail pesan per field.

### 3.5 Integration Testing (Feature Tests)

Pengujian integrasi ditulis menggunakan **Pest v4** dengan trait `LazilyRefreshDatabase` pada SQLite in-memory:
- `tests/Feature/Api/AuthTest.php`: menguji registrasi valid, 4 kasus validasi registrasi gagal (422), login pada seluruh mode token (`null`, `read`, `edit`, `delete`, `manage`), penolakan password salah & mode asing (422), akses `/api/profile` (401 vs 200), dan pencabutan token saat logout.
- `tests/Feature/Api/BlogCrudTest.php`: menguji pembuatan blog beserta penyimpanan `user_id`, daftar blog, filter `?mine=1` & pencarian `?q=`, detail blog, pembaruan blog, penghapusan blog, penolakan payload tidak valid (422), dan respons 404 untuk ID tidak ada.
- `tests/Feature/Api/BlogAuthorizationTest.php`: menguji penolakan akses tanpa token (401), penolakan token tanpa ability yang sesuai (403), serta penolakan pengguna lain mengakses/mengubah/menghapus blog milik orang lain (403).

### 3.6 Unit Testing

Pengujian unit menguji logika murni tanpa ketergantungan HTTP atau database:
- `tests/Unit/BlogOwnershipTest.php`: memverifikasi `BlogOwnership::allows()` untuk skenario pemilik, pengguna lain, dan owner `null`.
- `tests/Unit/TokenAbilityResolverTest.php`: memverifikasi `TokenAbilityResolver::resolve()` untuk semua mode valid, default fallback, normalisasi huruf/spasi, pelemparan `InvalidArgumentException` pada mode asing, serta `TokenAbilityResolver::isValidMode()`.

---

## 4. Hasil Pengujian

### 4.1 Hasil Automated Testing (Pest)

Perintah yang dijalankan:
```bash
php artisan test --compact
```

Hasil eksekusi:
- **Total test:** 43 test
- **Lulus:** 43 passed (0 failed)
- **Total assertions:** 128 assertions
- **Durasi:** ~1.33 detik

### 4.2 Hasil Pengujian Antarmuka Web & Responsif (YUME GATEWAY)

Antarmuka klien web (`resources/views/welcome.blade.php`, `resources/css/app.css`, `resources/js/app.js`) dirancang dengan gaya **Tactile Micro-UI / Neumorphic-Glass Hybrid** (detail sistem desain tercatat di `DESIGN.md`) dan diverifikasi langsung menggunakan Chrome DevTools:

| Aspek Uji | Target / Ukuran | Hasil |
| --- | --- | --- |
| Kontras warna WCAG AA (`contrast-check.py`) | 19 pasangan Light & Dark | **PASS** (rasio terendah 5.66:1, seluruhnya >= 4.5:1) |
| Desktop Viewport | `1440 x 900` | **PASS** (`scrollWidth: 1432 <= 1440`, nol overflow) |
| Tablet Viewport | `768 x 1024` | **PASS** (`scrollWidth: 768 <= 768`, navigasi bawah aktif) |
| Mobile Viewport (Emulated Touch) | `375 x 812` | **PASS** (`scrollWidth: 375 <= 375`, target tap `44px`) |
| Theme Toggle | Light <-> Dark | **PASS** (`data-theme` berubah mulus, teks terbaca) |
| Tipografi Self-Hosted (`Vite::fonts()`) | Bricolage Grotesque, Onest, Azeret Mono | **PASS** (ketiga keluarga font terunduh & aktif) |
| Alur Interaktif Live | Register -> Login -> 422 -> Create 201 -> Detail + Escape -> Delete 200 -> Profile 200 -> Logout | **PASS** (nol error JavaScript runtime) |

---

## 5. Cara Menjalankan Proyek Secara Lokal

```bash
# 1. Clone repository
git clone https://github.com/callmezext/YUME-API.git
cd YUME-API

# 2. Pasang dependensi backend & frontend
composer install
npm install

# 3. Siapkan environment & database SQLite
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

# 4. Build aset frontend
npm run build

# 5. Jalankan test suite (Integration + Unit)
php artisan test --compact

# 6. Jalankan server lokal
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser untuk mencoba konsol **YUME GATEWAY**, atau `/docs/api` untuk melihat spesifikasi OpenAPI.

---

## 6. Kesimpulan

Seluruh kebutuhan praktikum API (Authentikasi Sanctum, Otorisasi berlapis berbasis ability & kepemilikan, CRUD/BREAD blog, Validation via Form Request, Integration Testing, dan Unit Testing) telah terimplementasi secara terstruktur dan terverifikasi oleh 43 automated test Pest serta pengujian langsung pada antarmuka klien responsif **YUME GATEWAY**.
