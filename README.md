# StockFlow

StockFlow adalah aplikasi inventaris dan pemrosesan pesanan berbasis Laravel, Inertia, dan Vue. Aplikasi menyediakan UI web, API JSON ber-token Sanctum, kontrol akses per nama route, pencatatan stok, alur pesanan, dashboard, notifikasi, dan ekspor laporan.

## Arsitektur

- **Web**: route Laravel bernama menghasilkan halaman Inertia/Vue. Route dilindungi autentikasi, verifikasi email, dan middleware `PermissionCheck`.
- **API**: endpoint JSON berada di prefix `/api`, memakai Sanctum dan middleware `PermissionCheck`. Prefix nama route `api.` dihapus saat memeriksa hak akses, sehingga `products.index` berlaku untuk route web maupun `api.products.index`.
- **Domain**: service di `app/Services` menangani RBAC, produk, pergerakan stok, pesanan, dashboard, dan ekspor. Controller web dan API dipisahkan.
- **Stok/pesanan**: konfirmasi pesanan mereservasi stok; pemenuhan mengurangi stok dan reservasi; pembatalan pesanan terkonfirmasi melepas reservasi. Total dan snapshot harga item dihitung di server.
- **Background jobs**: ekspor pesanan masuk ke queue, dengan konfigurasi lokal `database`.
- **Realtime**: notifikasi low-stock tersimpan di database dan disiarkan ke private channel user melalui Laravel Reverb saat stok baru melewati batas minimum.
- **Database**: SQLite dipakai sebagai default lokal; MySQL dapat dipilih melalui `.env`.

## Persiapan lokal

Persyaratan: PHP 8.3+, Composer, Node.js/npm, dan ekstensi PHP yang dibutuhkan Laravel serta Sanctum.

```bash
composer install
cp .env.example .env
mkdir -p database
touch database/database.sqlite
php artisan key:generate
npm ci
php artisan reverb:install
php artisan migrate --seed
php artisan storage:link
npm run build
```

`.env.example` memakai SQLite, queue database, dan filesystem public. `SANCTUM_STATEFUL_DOMAINS` harus memuat host dan port yang dipakai membuka aplikasi agar request API same-origin dapat memakai sesi web. Untuk MySQL, ubah `DB_CONNECTION` menjadi `mysql` dan isi host, port, database, username, serta password. Jangan gunakan `APP_DEBUG=true` atau kredensial demo di production.

Untuk development, jalankan di terminal terpisah:

```bash
php artisan serve
php artisan queue:work --tries=3
php artisan reverb:start
npm run dev
```

Queue worker wajib aktif agar ekspor dan event broadcast yang diantrekan dapat diproses. `php artisan reverb:install` membuat kredensial Reverb lokal di `.env`; Reverb berjalan di port `8080` secara default. Untuk menonaktifkan realtime, gunakan `BROADCAST_CONNECTION=log` dan kosongkan `VITE_REVERB_APP_KEY`. Untuk mengaktifkannya kembali, pastikan `BROADCAST_CONNECTION=reverb` dan variabel `REVERB_*`/`VITE_REVERB_*` tersedia, lalu jalankan ulang `npm run dev` atau `npm run build`. Jangan commit nilai secret Reverb. Jalankan `php artisan test` untuk test suite Laravel.

## Akun demo

Seeder lokal membuat akun demo dengan password acak 32 karakter. Email tetap menjadi identifier login; password bukan email dan tidak memiliki nilai default bersama. Password baru ditampilkan satu kali di output `php artisan migrate --seed` atau saat akun lama dengan password default diputar. Simpan output tersebut dengan aman. Seeder data demo dilewati di production.

| Role      | Email login             | Cakupan                                                                                                       |
| --------- | ----------------------- | ------------------------------------------------------------------------------------------------------------- |
| Admin     | `admin@example.com`     | Super-admin; melewati pemeriksaan permission                                                                  |
| Sales     | `sales@example.com`     | Dashboard, katalog yang diizinkan, ekspor, dan pengelolaan pesanan sendiri; tidak dapat membuka halaman admin |
| Warehouse | `warehouse@example.com` | Dashboard, stok, pergerakan stok, notifikasi, dan aksi gudang pada pesanan; tidak dapat membuka halaman admin |

Masukkan email di atas sebagai nama login dan password acak yang dicetak seeder pada kolom password. Jangan menyalin password ke README, source control, atau production. Jika output hilang, setel ulang password akun lokal melalui panel admin atau Tinker. Registrasi publik dimatikan secara default; akun juga dapat memperoleh token API lewat `POST /api/login`.

## Hak akses Web dan API

Role disimpan pada `users.roles_id`; `PermissionAccess` dibentuk dari nama route Laravel oleh seeder. Relasi `permission_roles` menyimpan pasangan role-access, sedangkan `permission_users` menyimpan permission efektif per user setelah sinkronisasi role dan penyesuaian khusus. Route API menggunakan permission yang sama dengan web setelah prefix `api.` dinormalisasi. Contoh: permission `products.index` memberikan akses ke `GET /products` dan `GET /api/products`. UI sidebar menyaring menu, tetapi middleware server tetap otoritatif dan menolak route terlindungi yang belum terdaftar.

Setiap halaman aplikasi menyediakan ikon tanda tanya di kanan bawah yang menjelaskan tujuan dan cara penggunaan fitur. Di Permission Access, pilih Role atau User khusus; perubahan role disinkronkan ke semua user yang menggunakannya.

Admin memiliki flag `is_super_admin`. Seeder memberi semua permission kepada role admin selain bypass tersebut. Sales dibatasi ke pesanan miliknya pada daftar pesanan; warehouse mendapat route operasi gudang sesuai konfigurasi role permission.

## API

Semua endpoint di bawah memakai prefix `/api`. Kecuali `POST /login` dan registrasi (nonaktif default), endpoint memerlukan autentikasi Sanctum dan permission route terkait.

| Method                          | Path                                                      | Keterangan                                       |
| ------------------------------- | --------------------------------------------------------- | ------------------------------------------------ |
| `POST`                          | `/login`                                                  | Login dan membuat bearer token                   |
| `POST`                          | `/register`                                               | Registrasi; fitur dimatikan default              |
| `POST`                          | `/logout`                                                 | Revoke token aktif                               |
| `GET`                           | `/dashboard`                                              | Ringkasan dashboard                              |
| `GET`, `POST`                   | `/products`                                               | Daftar dan buat produk                           |
| `GET`, `PUT`, `PATCH`, `DELETE` | `/products/{product}`                                     | Lihat, ubah, atau nonaktifkan produk             |
| `POST`                          | `/products/{product}/stock-in`                            | Catat stok masuk                                 |
| `GET`                           | `/stock-movements`                                        | Riwayat pergerakan stok                          |
| `GET`, `POST`                   | `/orders`                                                 | Daftar dan buat draft pesanan                    |
| `GET`, `PUT`, `PATCH`           | `/orders/{order}`                                         | Lihat atau ubah draft                            |
| `POST`                          | `/orders/{order}/confirm`                                 | Konfirmasi dan reservasi stok                    |
| `POST`                          | `/orders/{order}/fulfil`                                  | Penuhi pesanan                                   |
| `POST`                          | `/orders/{order}/cancel`                                  | Batalkan draft/confirmed order                   |
| `GET`                           | `/reports/orders/exports`                                 | Daftar ekspor milik user                         |
| `POST`                          | `/reports/orders/export`                                  | Antrekan ekspor CSV/XLSX                         |
| `GET`                           | `/reports/orders/export/{exportLog}/download`             | Unduh ekspor selesai                             |
| `GET`                           | `/notifications`                                          | Daftar notifikasi                                |
| `POST`                          | `/notifications/mark-all-read`                            | Tandai semua notifikasi sebagai dibaca           |
| `POST`                          | `/notifications/{notification}/read`                      | Tandai satu notifikasi sebagai dibaca            |
| `GET`, `POST`                   | `/admin/users`                                            | Daftar dan buat user                             |
| `GET`, `PUT`, `PATCH`, `DELETE` | `/admin/users/{user}`                                     | Lihat, ubah, atau nonaktifkan user               |
| `GET`, `POST`                   | `/admin/roles`                                            | Daftar dan buat role                             |
| `GET`, `PUT`, `PATCH`, `DELETE` | `/admin/roles/{role}`                                     | Lihat, ubah, atau hapus role                     |
| `GET`, `POST`                   | `/admin/permission-access`                                | Daftar dan buat permission route                 |
| `GET`, `PUT`, `PATCH`, `DELETE` | `/admin/permission-access/{permissionAccess}`             | Lihat, ubah, atau hapus permission               |
| `POST`                          | `/admin/permission-access/{permissionAccess}/toggle-role` | Toggle permission beserta pohon child untuk role |
| `POST`                          | `/admin/permission-access/{permissionAccess}/toggle-user` | Toggle permission beserta pohon child untuk user |
| `GET`, `DELETE`                 | `/admin/permission-fails`                                 | Daftar dan hapus catatan kegagalan permission    |
| `GET`                           | `/admin/permission-fails/{permissionFail}`                | Lihat catatan kegagalan permission               |

Contoh login API lokal:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@example.com","password":"password","device_name":"local"}'
```

Gunakan token pada respons sebagai `Authorization: Bearer <token>` untuk endpoint terlindungi.

## Asumsi dan trade-off

- Harga menggunakan decimal dua angka; belum ada pajak atau diskon sehingga grand total sama dengan subtotal.
- `stock` adalah stok fisik dan `reserved_stock` adalah stok tertahan pesanan; ketersediaan dihitung sebagai selisih keduanya.
- Penghapusan produk dilakukan dengan menonaktifkan `is_active`, bukan menghapus riwayat stok.
- Penguncian baris produk saat konfirmasi/pemenuhan mengurangi race condition pada database yang mendukung row-level locks. SQLite lokal tidak merepresentasikan konkurensi database production secara penuh.
- Queue memakai database agar tidak memerlukan Redis untuk setup lokal. CSV/XLSX dibuat oleh job; XLSX menggunakan writer minimal tanpa dependensi spreadsheet eksternal.
- Low-stock alert dikirim saat stok tersedia menyeberang dari atas batas minimum menjadi sama dengan atau di bawahnya; perubahan selanjutnya saat stok masih rendah tidak mengirim alert duplikat. Hanya user aktif dengan role admin/super-admin atau warehouse yang menerima notifikasi.
- Gambar produk memakai disk public; file ekspor memakai disk local. `php artisan storage:link` diperlukan agar gambar tersedia dari web.
- `RolePermissionSeeder` membuat role dan pohon `PermissionAccess` dari nama route Laravel, lalu mengisi pasangan role-access pada `permission_roles`. `DemoDataSeeder` membuat user dengan `roles_id` dan menyinkronkan akses efektif user ke `permission_users`; perubahan permission role juga menyinkronkan ulang user di role tersebut. Route yang belum terdaftar pada permission ditolak dengan 404 dan dicatat, bukan dibiarkan lewat. Slug role dibuat otomatis dari nama.

## Library dan AI tooling

| Library/tool            | Penggunaan                                                                                 |
| ----------------------- | ------------------------------------------------------------------------------------------ |
| Laravel                 | Backend, routing, ORM, queue, notifications, validation                                    |
| Laravel Fortify         | Login, verifikasi email, two-factor, passkeys; registrasi dimatikan default                |
| Laravel Sanctum         | Bearer token untuk API                                                                     |
| Inertia Laravel + Vue 3 | UI web SPA tanpa API client terpisah                                                       |
| Laravel Wayfinder       | Helper route/action bertipe untuk frontend                                                 |
| Pest                    | Feature dan unit tests                                                                     |
| Faker                   | Data factory dan test                                                                      |
| Laravel Boost           | Tooling development dan konteks Laravel untuk coding assistant                             |
| GitHub Copilot          | Bantuan implementasi dan dokumentasi; perubahan tetap ditinjau dan divalidasi melalui test |

Jangan menaruh `.env`, token, atau kredensial di prompt maupun commit. Tinjau kode yang dihasilkan AI sebelum digunakan di production.

## Cheat sheet `php artisan tinker`

Buka REPL:

```bash
php artisan tinker
```

### Membuat 5.000 produk, 5.000 pesanan beserta item, dan 10.000 pergerakan stok

Contoh ini untuk database lokal/dev. Seeder perlu dijalankan lebih dulu agar akun sales tersedia. Query log dimatikan dan insert dilakukan dalam batch 50 baris supaya ukuran memori dan parameter SQLite tetap terkendali.

```php
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

DB::disableQueryLog();

$salesUserId = User::query()->where('email', 'sales@example.com')->value('id');
if (! $salesUserId) {
    throw new RuntimeException('Run php artisan db:seed first.');
}

$batch = Str::upper(Str::random(6));
$productIds = [];
$productSkus = [];
$productNames = [];
$productRows = [];
$now = now();

for ($i = 1; $i <= 5000; $i++) {
    $id = (string) Str::ulid();
    $sku = 'BULK-'.$batch.'-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT);
    $name = 'Bulk product '.$i;

    $productIds[] = $id;
    $productSkus[] = $sku;
    $productNames[] = $name;
    $productRows[] = [
        'id' => $id,
        'sku' => $sku,
        'name' => $name,
        'category' => 'Bulk demo',
        'price' => '1.00',
        'stock' => 102,
        'reserved_stock' => 0,
        'minimum_stock' => 10,
        'image_path' => null,
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ];

    if (count($productRows) === 50) {
        DB::table('products')->insert($productRows);
        $productRows = [];
    }
}
if ($productRows) {
    DB::table('products')->insert($productRows);
}

$orderRows = [];
$itemRows = [];
for ($i = 1; $i <= 5000; $i++) {
    $orderId = (string) Str::ulid();
    $productIndex = $i - 1;
    $productId = $productIds[$productIndex];

    $orderRows[] = [
        'id' => $orderId,
        'order_number' => 'BULK-'.$batch.'-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
        'user_id' => $salesUserId,
        'customer_name' => 'Bulk customer '.$i,
        'customer_phone' => null,
        'customer_email' => null,
        'status' => 'draft',
        'subtotal' => '1.00',
        'grand_total' => '1.00',
        'notes' => 'Bulk demo data',
        'confirmed_at' => null,
        'fulfilled_at' => null,
        'cancelled_at' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ];
    $itemRows[] = [
        'id' => (string) Str::ulid(),
        'order_id' => $orderId,
        'product_id' => $productId,
        'product_sku_snapshot' => $productSkus[$productIndex],
        'product_name_snapshot' => $productNames[$productIndex],
        'unit_price' => '1.00',
        'quantity' => 1,
        'subtotal' => '1.00',
        'created_at' => $now,
        'updated_at' => $now,
    ];

    if (count($orderRows) === 50) {
        DB::table('orders')->insert($orderRows);
        DB::table('order_items')->insert($itemRows);
        $orderRows = [];
        $itemRows = [];
    }
}
if ($orderRows) {
    DB::table('orders')->insert($orderRows);
    DB::table('order_items')->insert($itemRows);
}

$movementRows = [];
for ($i = 1; $i <= 10000; $i++) {
    $productIndex = ($i - 1) % 5000;
    $stockBefore = 100 + intdiv($i - 1, 5000);
    $movementRows[] = [
        'id' => (string) Str::ulid(),
        'product_id' => $productIds[$productIndex],
        'user_id' => $salesUserId,
        'type' => 'in',
        'quantity' => 1,
        'stock_before' => $stockBefore,
        'stock_after' => $stockBefore + 1,
        'reserved_before' => 0,
        'reserved_after' => 0,
        'reference' => 'BULK-'.$batch.'-'.$i,
        'notes' => 'Bulk demo movement',
        'created_at' => $now,
    ];

    if (count($movementRows) === 50) {
        DB::table('stock_movements')->insert($movementRows);
        $movementRows = [];
    }
}
if ($movementRows) {
    DB::table('stock_movements')->insert($movementRows);
}

dump(['products' => 5000, 'orders' => 5000, 'order_items' => 5000, 'stock_movements' => 10000]);
```

### Membuat role dan user

`UserService::createUserWithRole()` menetapkan role berdasarkan slug dan otomatis menyinkronkan permission role ke user.

```php
use App\Services\RoleService;
use App\Services\UserService;

$role = app(RoleService::class)->store([
    'name' => 'Auditor',
    'slug' => 'auditor',
    'is_super_admin' => false,
    'description' => 'Read-only audit access',
]);

$user = app(UserService::class)->createUserWithRole([
    'name' => 'Audit User',
    'email' => 'audit@example.com',
    'password' => 'change-this-password',
], $role->slug);
```

### Membuat permission route dan menugaskannya ke role

```php
use App\Models\PermissionAccess;
use App\Models\PermissionRole;
use App\Services\PermissionAccessService;
use App\Services\PermissionRoleService;
use App\Services\PermissionUserService;

$accessService = app(PermissionAccessService::class);
$parent = $accessService->store([
    'permission_access_route_name' => 'audit-tools',
    'permission_access_name' => 'Audit Tools',
]);
$accessService->saveWithBasicAll((string) $parent->id);
$accessService->saveCustomActions((string) $parent->id, ['export' => 'Export']);

$exportAccess = PermissionAccess::query()
    ->where('permission_access_full_route_name', 'audit-tools.export')
    ->firstOrFail();
PermissionRole::query()->firstOrCreate([
    'roles_id' => $role->id,
    'permission_accesses_id' => $exportAccess->id,
]);

app(PermissionUserService::class)->syncByRole((string) $role->id);
```

Route Laravel yang dilindungi harus memakai nama yang sama, misalnya `audit-tools.export`; permission saja tidak membuat endpoint baru.

### Toggle permission satu user

```php
app(PermissionUserService::class)->toggleWithTree(
    (string) $user->id,
    (string) $exportAccess->id,
);
```

### Inspeksi kegagalan permission, revoke token, dan tandai notifikasi terbaca

```php
use App\Models\PermissionFail;

$latestFailure = PermissionFail::query()->latest()->first();
$latestFailure?->only([
    'permission_fail_status',
    'permission_fail_current_route',
    'hits',
]);

$token = $user->tokens()->latest()->first();
$token?->delete();

$markedRead = $user->unreadNotifications()->update(['read_at' => now()]);
dump(['notifications_marked_read' => $markedRead]);
```
