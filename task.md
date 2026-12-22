# StockFlow — Master Task (Laravel 13 + Inertia v3 Vue 3 + Fortify + Sanctum)

## Global Rules (WAJIB DIPATUHI SETIAP STEP)

1. **Kerjakan HANYA 1 STEP** sesuai instruksi user. DILARANG mengerjakan step lain dalam 1 giliran.
2. **Baca `progress.md` terlebih dahulu** sebelum menulis file apa pun:
    - Status `[x] DONE` atau `[-] SKIPPED` → **SKIP** (jangan tulis ulang/ubah).
    - Status `[~] PARTIAL` atau `[!] FAILED/LIMIT` → lanjutkan/perbaiki _hanya_ file tersebut.
    - Status `[ ] PENDING` → kerjakan sesuai daftar step aktif.
3. **DILARANG** menjalankan `php -l`, linter, cek typo, scan folder/file di luar step aktif, atau menulis penjelasan teori panjang.
4. **Migration filename:** selalu gunakan wildcard `*_create_..._table.php` saat merujuk migration baru; jangan menebak tanggal. Gunakan `php artisan make:...` terlebih dahulu (kecuali file sudah ada).
5. **Arsitektur baku:**
   `Route` → `Middleware (Auth + PermissionCheck)` → `FormRequest (1 file Store & Update)` → `Controller Thin (Web Inertia | Api Resource)` → `Service (Model-Based)` → `Model (ULID)`.
6. **Service rule:** seluruh business logic wajib di `app/Services/*Service.php`. Jika service butuh logic model lain, inject service model tersebut (dilarang duplikasi query/logic).
7. **Notifications rule (anti N+1):** untuk "Mark all as read", SELALU gunakan query massal:
   `$user->unreadNotifications()->update(['read_at' => now()]);`
8. **Wajib update `progress.md`** di akhir setiap step sebelum berhenti (ubah status file menjadi `[x] DONE`, `[~] PARTIAL`, atau `[!] FAILED/LIMIT` beserta catatan file terakhir jika berhenti).

---

## [STEP-00] Setup Awal: Sanctum API, Ubah `users.id` ke ULID & Notifications Table

> **Cek dulu sebelum jalankan command:** jika file/perubahan sudah terpasang, tandai `SKIPPED` di `progress.md` dan jangan duplikasi migration.

1. **Install API (Sanctum):**
    - Jalankan: `php artisan install:api`
    - `app/Models/User.php`:
        - Di atas class: `use Laravel\Sanctum\HasApiTokens;`
        - Di dalam class: `use HasApiTokens;`
    - `config/sanctum.php`:
        - Tambahkan type-cast `(string)` sebelum `env('SANCTUM_STATEFUL_DOMAINS', ...)` di dalam fungsi `explode()`.

2. **Ubah `users.id` ke ULID:**
    - `database/migrations/0001_01_01_000000_create_users_table.php`:
        - `users.id` → `$table->ulid('id')->primary()`
        - `sessions.user_id` → `$table->foreignUlid('user_id')->nullable()->index()`
    - `database/migrations/2024_01_01_000000_create_passkeys_table.php` (atau `*_create_passkeys_table.php` jika ada):
        - `passkeys.user_id` → `$table->foreignUlid('user_id')->constrained()->cascadeOnDelete()`
    - `database/migrations/*_create_personal_access_tokens_table.php`:
        - `$table->morphs('tokenable')` → `$table->ulidMorphs('tokenable')`
    - `app/Models/User.php`:
        - Tambah trait `HasApiTokens` & `HasUlids`
        - Ubah PHPDoc `@property int $id` → `@property string $id`
    - `resources/js/types/auth.ts` (atau `index.d.ts` jika memakai nama tersebut):
        - Ubah tipe properti `id` pada interface `User` dari `number` → `string`
    - `app/Concerns/ProfileValidationRules.php` (jika ada):
        - Ubah tipe parameter `$userId` dari `?int` → `?string` pada `protected function profileRules` & `emailRules`

3. **Siapkan Tabel Notifications:**
    - Jalankan: `php artisan make:notifications-table`
    - `database/migrations/*_create_notifications_table.php`:
        - Ubah `$table->morphs('notifiable')` → `$table->ulidMorphs('notifiable')`

4. Update `progress.md` untuk `[STEP-00]`, lalu STOP.

---

## [STEP-01] Konfigurasi Fortify, Middleware Bootstrap & Inertia v3 Share

**Target files:**

- `config/fortify.php`
- `bootstrap/app.php`
- `app/Providers/FortifyServiceProvider.php`
- `app/Http/Middleware/EnsureFortifyFeatureEnabled.php`
- `app/Http/Middleware/HandleInertiaRequests.php`

**Instruksi:**

1. Nonaktifkan `Features::registration()` secara default di `config/fortify.php` (Web & API mengikuti 1 sumber config ini).
2. Buat `EnsureFortifyFeatureEnabled` (cek parameter fitur Fortify, misalnya `registration`). Jika nonaktif → return JSON `404` untuk API/`expectsJson()`, atau `abort(404)` untuk Web.
3. Daftarkan alias middleware `permission.check` dan `fortify.feature` di `bootstrap/app.php`.
4. Di `HandleInertiaRequests`: share `auth.user` (id string ULID, name, email, role, `is_super_admin`), `auth.permissions` (array `permission_access_full_route_name`), `auth.unreadNotificationsCount`, `features.registrationEnabled`, dan `flash` message.
5. Update `progress.md` untuk `[STEP-01]`, lalu STOP.

---

## [STEP-02] Scaffold via Artisan + Migrations, Enums & Models (ULID)

**Jalankan command scaffold (skip jika file sudah ada):**

```bash
php artisan make:model Role -mfs
php artisan make:model PermissionAccess -mfs
php artisan make:model PermissionRole -m
php artisan make:model PermissionUser -m
php artisan make:model PermissionFail -m
php artisan make:model Product -mfs
php artisan make:model StockMovement -mf
php artisan make:model Order -mfs
php artisan make:model OrderItem -mf
php artisan make:model ExportLog -m
php artisan make:migration add_role_and_status_to_users_table --table=users
php artisan make:enum Enums/OrderStatus --string
php artisan make:enum Enums/StockMovementType --string

```

**Target files yang diisi:**

- `database/migrations/*_create_roles_table.php`
- `database/migrations/*_add_role_and_status_to_users_table.php` (tambah `roles_id` nullable FK ULID → `roles`, `is_active` boolean default true + index)
- `database/migrations/*_create_permission_accesses_table.php`
- `database/migrations/*_create_permission_roles_table.php`
- `database/migrations/*_create_permission_users_table.php`
- `database/migrations/*_create_permission_fails_table.php`
- `database/migrations/*_create_products_table.php`
- `database/migrations/*_create_stock_movements_table.php`
- `database/migrations/*_create_orders_table.php`
- `database/migrations/*_create_order_items_table.php`
- `database/migrations/*_create_export_logs_table.php`
- `app/Enums/OrderStatus.php` (`draft`, `confirmed`, `fulfilled`, `cancelled`)
- `app/Enums/StockMovementType.php` (`in`, `reserve`, `release`, `fulfil`, `adjustment`)
- `app/Models/*.php` (`Role`, `User`, `PermissionAccess`, `PermissionRole`, `PermissionUser`, `PermissionFail`, `Product`, `StockMovement`, `Order`, `OrderItem`, `ExportLog`)

**Spesifikasi skema & model:**

1. Semua tabel utama memakai `ulid('id')->primary()`, `foreignUlid(...)`, dan nama constraint/index pendek eksplisit (kompatibel MySQL/PostgreSQL). Pastikan urutan migration aman (alter `users` dibuat setelah `roles`).
2. RBAC:

- `roles`: `name`, `slug` (unique: `admin`, `sales`, `warehouse`), `is_super_admin` (boolean), `description`.
- `permission_accesses`: `parent_permission_accesses_id` (nullable self-FK), `permission_access_route_name`, `permission_access_name`, `permission_access_child_number` (unsigned int default 0), `permission_access_full_route_name` (nullable unique/indexed), `permission_access_full_name` (nullable). Sertakan helper tree bersih (`parent`, `children`, `getAllDescendants`, `getAllIdArrayDescendants`, `getAllAncestors`, `showPermissionAccessRoute`, `showPermissionAccessName`).
- `permission_roles`: `roles_id`, `permission_accesses_id` (unique pair).
- `permission_users`: `users_id`, `permission_accesses_id` (unique pair).
- `permission_fails`: `users_id` (nullable FK), `permission_accesses_id` (nullable FK), `permission_fail_status` (`403`/`404`), `permission_fail_current_route`, `permission_fail_full_url`, `hits` (default 1).

3. StockFlow:

- `products`: `sku` (unique), `name`, `category` (indexed), `price` (decimal 15,2), `stock` (unsigned int), `reserved_stock` (unsigned int default 0), `minimum_stock` (unsigned int default 0), `image_path` (nullable), `is_active` (boolean default true, indexed). Tambah accessor `available_stock = stock - reserved_stock` & `is_low_stock = available_stock <= minimum_stock`.
- `stock_movements`: `product_id`, `user_id` (nullable), `type`, `quantity`, `stock_before`, `stock_after`, `reserved_before`, `reserved_after`, `reference` (indexed), `notes`, `created_at` (indexed).
- `orders`: `order_number` (unique), `user_id` (indexed), `customer_name`, `customer_phone`, `customer_email`, `status` (indexed), `subtotal`, `grand_total`, `notes`, `confirmed_at`, `fulfilled_at`, `cancelled_at`, timestamps (index `created_at`).
- `order_items`: `order_id`, `product_id`, `product_sku_snapshot`, `product_name_snapshot`, `unit_price` (price snapshot), `quantity`, `subtotal`.
- `export_logs`: `user_id`, `date_from`, `date_to`, `format` (`csv`/`xlsx`), `status` (`queued`/`processing`/`completed`/`failed`), `file_path`, `error_message`.

4. Semua model menggunakan `HasUlids` + casts enum/decimal/boolean yang tepat.
5. Update `progress.md` untuk `[STEP-02]`, lalu STOP.

---

## [STEP-03] Services Layer — RBAC & User Management

**Target files:**

- `app/Services/RoleService.php`
- `app/Services/PermissionAccessService.php`
- `app/Services/PermissionRoleService.php`
- `app/Services/PermissionUserService.php`
- `app/Services/PermissionFailService.php`
- `app/Services/UserService.php`

**Instruksi:**

1. Pola method seragam: `baseQuery()`, `all()`, `paginate(?string $search = null, int $perPage = 10)` (dukung prefix exact `===`, wajib **allowlist kolom searchable** — jangan `Schema::getColumnListing`), `store()`, `update()`, `destroy()`.
2. `PermissionAccessService`: otomatis hitung `permission_access_child_number`, `permission_access_full_route_name`, `permission_access_full_name`. Sediakan `saveWithBasicAll($id)` (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`), `saveCustomActions($id, array $actions)`, dan `checkHasChild($id)` (throw `\DomainException`).
3. `PermissionRoleService`: `toggleWithTree(string $roleId, string $permissionAccessId)` (parent & children otomatis) dan `assignByRouteNames(string $roleId, array $routeNames)`.
4. `PermissionUserService`: `sync(string $userId)` (transaction), `syncByRole(string $roleId)`, `toggleWithTree(...)`, `getUserRouteNames(string $userId)`.
5. `PermissionFailService`: `record(...)` dengan `firstOrCreate` + increment `hits`.
6. `UserService`: CRUD + deactivate, inject `PermissionUserService` untuk auto-`sync()` saat user dibuat/ganti role, plus helper `createUserWithRole(array $data, string $roleSlug)` untuk tinker/seeder.
7. Update `progress.md` untuk `[STEP-03]`, lalu STOP.

---

## [STEP-04] Services Layer — StockFlow Domain & Queued Export Job

**Scaffold job (skip jika sudah ada):** `php artisan make:job ExportOrdersJob`

**Target files:**

- `app/Services/ProductService.php`
- `app/Services/StockMovementService.php`
- `app/Services/OrderService.php`
- `app/Services/DashboardService.php`
- `app/Services/OrderExportService.php`
- `app/Jobs/ExportOrdersJob.php`

**Instruksi:**

1. `ProductService`: paginate (search SKU/nama + exact `===`, filter `category`, `low_stock`, `is_active`, allowlisted sort), store/update/deactivate (non-hard delete), upload gambar disk `public`. Stok awal memanggil `StockMovementService`.
2. `StockMovementService`: `recordMovement(...)` (dalam transaksi caller) & `recordIncomingStock(...)` (`DB::transaction` + `lockForUpdate()`), paginate dengan eager load `product` & `user`.
3. `OrderService`:

- `paginate` (Sales hanya order miliknya).
- `createDraft` & `updateDraft`: minimal 1 item aktif, ambil snapshot harga/SKU/nama dari DB, **server menghitung ulang subtotal & grand total** (abaikan total dari client).
- `confirm`: `DB::transaction` + lock row order & lock semua `products` terurut `id` ascending (`lockForUpdate()`). Pastikan status `draft` dan `stock - reserved_stock >= qty`; jika kurang throw `\DomainException` (422). Update `reserved_stock`, `status`, `confirmed_at`, catat movement `reserve` via `StockMovementService`.
- `fulfil`: transaksi + lock order & products terurut; pastikan `confirmed`, kurangi `stock` & `reserved_stock`, catat movement `fulfil`.
- `cancel`: dari `draft`/`confirmed`; jika `confirmed`, lepas `reserved_stock` & catat movement `release`.

4. `DashboardService`: total penjualan hari ini, jumlah order per status, low-stock products, **top 5 products bulan ini** (bebas N+1).
5. `OrderExportService` & `ExportOrdersJob`: export CSV (chunked/streamed agar hemat memori untuk ribuan order) atau Excel berdasarkan rentang tanggal ke `storage/app/exports/`, update status `export_logs`.
6. Update `progress.md` untuk `[STEP-04]`, lalu STOP.

---

## [STEP-05] Middleware `PermissionCheck`, Policies, Single FormRequests & API Resources

**Target files:**

- `app/Http/Middleware/PermissionCheck.php`
- `app/Policies/UserPolicy.php`, `ProductPolicy.php`, `OrderPolicy.php`
- **Form Requests (1 file menangani Store & Update):**
- `app/Http/Requests/Auth/LoginRequest.php`, `RegisterRequest.php`
- `app/Http/Requests/UserRequest.php`, `RoleRequest.php`, `PermissionAccessRequest.php`
- `app/Http/Requests/ProductRequest.php`, `StockInRequest.php`, `OrderRequest.php`, `OrderExportRequest.php`

- **API Resources:**
- `app/Http/Resources/UserResource.php`, `RoleResource.php`, `PermissionAccessResource.php`, `PermissionFailResource.php`
- `app/Http/Resources/ProductResource.php`, `StockMovementResource.php`, `OrderResource.php`, `OrderItemResource.php`, `DashboardResource.php`, `ExportLogResource.php`

**Instruksi:**

1. `PermissionCheck`:

- Null-safe: `$rawRoute = $request->route()?->getName();` jika kosong lewatkan.
- Normalisasi: `$currentRoute = Str::after($rawRoute, 'api.');` (1 key hak akses berlaku untuk Web & API).
- Allowlist system routes (`login`, `logout`, `register`, `sanctum.*`, `storage.*`, `up`, `error-403`).
- Cek `PermissionAccess` by `permission_access_full_route_name`.
- Jika terdaftar: wajib auth; bypass jika `$user->role?->is_super_admin === true`; cek `PermissionUser`. Jika ditolak → `PermissionFailService::record(..., '403', ...)`; API return JSON `403` dengan `id` fail, Web `abort(403, 'ID:'.$fail->id)`.
- Jika tidak terdaftar → log `'404'` via `PermissionFailService::record(...)`.

2. Policies: level record (`OrderPolicy`: Sales hanya akses/ubah/confirm/cancel order miliknya; Warehouse hanya `fulfil` order `confirmed`; Admin bypass).
3. FormRequest tunggal Store & Update pakai `$this->isMethod(...)` / `$this->route(...)` (`Rule::unique(...)->ignore(...)`). Abaikan total dari client pada `OrderRequest`.
4. API Resources memakai `whenLoaded(...)`, tampilkan `available_stock` & `is_low_stock` di `ProductResource`.
5. Update `progress.md` untuk `[STEP-05]`, lalu STOP.

---

## [STEP-06] Controllers (Web Inertia & Api Sanctum) + Symmetric Routes

**Target files:**

- **Web Controllers (`app/Http/Controllers/Web/`):**
  `DashboardController`, `ProductController`, `StockMovementController`, `OrderController`, `ReportExportController`, `NotificationController` (dengan bulk `markAllAsRead`: `$user->unreadNotifications()->update(['read_at' => now()])`), `Admin/UserController`, `Admin/RoleController`, `Admin/PermissionAccessController`, `Admin/PermissionFailController`.
- **API Controllers (`app/Http/Controllers/Api/`):**
  `AuthController`, `DashboardController`, `ProductController`, `StockMovementController`, `OrderController`, `ReportExportController`, `NotificationController`, `Admin/UserController`, `Admin/RoleController`, `Admin/PermissionAccessController`, `Admin/PermissionFailController`.
- **Routes:** `routes/web.php`, `routes/api.php`.

**Instruksi:**

1. Pisahkan Controller Web (Inertia/redirect) & API (API Resource JSON + HTTP status code akurat). Nol business logic; keduanya memakai `FormRequest` & `Service` yang sama persis.
2. `Api/AuthController`:

- `POST /api/login` (validasi aturan Fortify + cek `is_active`, terbitkan Sanctum token).
- `POST /api/register` (middleware `fortify.feature:registration`, auto-nonaktif saat dimatikan di `config/fortify.php`).
- `POST /api/logout` (revoke current token).

3. Route Web & API simetris (`/orders/{order}/confirm` ↔ `/api/orders/{order}/confirm`), route name dot-notation seragam (`admin.users.user.create` ↔ `api.admin.users.user.create`).
4. Pastikan 5 endpoint wajib tersedia: `POST /api/login`, `GET /api/products`, `POST /api/orders`, `GET /api/orders/{order}`, `POST /api/orders/{order}/confirm`.
5. Tambah endpoint `/notifications` & `/notifications/mark-all-read` (Web & API) yang memakai bulk update anti N+1.
6. Update `progress.md` untuk `[STEP-06]`, lalu STOP.

---

## [STEP-07A] Frontend Inertia v3 + Vue 3 — Layout, Auth, Dashboard & RBAC Admin

**Target files:**

- `resources/js/Layouts/AppLayout.vue` (sidebar dinamis berdasar `auth.permissions`, dropdown notifikasi + tombol Mark all as read)
- `resources/js/Components/Ui/Pagination.vue`, `StatusBadge.vue`, `EmptyState.vue`, `ErrorAlert.vue`, `LoadingSpinner.vue`
- `resources/js/Pages/Auth/Login.vue`
- `resources/js/Pages/Dashboard/Index.vue` (today sales, orders by status, low-stock table, top 5 products bulan ini, form queued export + status log & download) Include Dropdown Menu Like Users > User, Role; Permission > Permission Access, Permission Auth, Permission Role, Permission Fail; and the other.
- `resources/js/Pages/Admin/Users/Index.vue`, `Form.vue`
- `resources/js/Pages/Admin/Roles/Index.vue`, `Form.vue`
- `resources/js/Pages/Admin/PermissionAccess/Index.vue` (tree checkbox toggle role/user), `Form.vue`
- `resources/js/Pages/Admin/PermissionFail/Index.vue`

**Instruksi:** Gunakan `<script setup>` (sesuaikan `lang="ts"` bila proyek memakai TypeScript), responsif, loading/empty/error states jelas. Update `progress.md`, lalu STOP.

---

## [STEP-07B] Frontend Inertia v3 + Vue 3 — Products, Stock & Dynamic Orders

**Target files:**

- `resources/js/Pages/Products/Index.vue` (search debounce, filter kategori & low-stock, sort, pagination, highlight baris `available_stock <= minimum_stock`, modal incoming stock, edit & deactivate)
- `resources/js/Pages/Products/Form.vue` (create/edit + preview gambar)
- `resources/js/Pages/StockMovements/Index.vue`
- `resources/js/Pages/Orders/Index.vue`
- `resources/js/Pages/Orders/Form.vue` (tambah/hapus baris item **tanpa reload**, live subtotal & grand total saat mengetik, catatan server menghitung ulang saat simpan)
- `resources/js/Pages/Orders/Show.vue` (snapshot harga, timeline status, tombol aksi sesuai role & status + error state jelas)

**Instruksi:** Responsif, loading/empty/error states jelas. Update `progress.md`, lalu STOP.

---

## [STEP-08] Factories, Seeders & Feature Tests

**Target files:**

- `database/factories/RoleFactory.php`, `UserFactory.php`, `PermissionAccessFactory.php`, `ProductFactory.php`, `StockMovementFactory.php`, `OrderFactory.php`, `OrderItemFactory.php`
- `database/seeders/RolePermissionSeeder.php`, `DemoDataSeeder.php`, `DatabaseSeeder.php`
- `tests/Feature/AuthAndPermissionTest.php`
- `tests/Feature/ProductStockTest.php`
- `tests/Feature/OrderFlowAndConcurrencyTest.php`
- `tests/Feature/DashboardAndExportTest.php`

**Instruksi:**

1. Seed 3 role (`admin` super admin, `sales`, `warehouse`), seluruh hierarki `PermissionAccess` + mapping `PermissionRole`, 1 akun demo per role + `PermissionUserService::sync()`, produk contoh (termasuk low-stock), movement, dan order di semua status.
2. Tests wajib lulus untuk: auth Sanctum + registrasi publik nonaktif di Web & API, middleware `PermissionCheck` (403 logged & key `api.*` identik Web), CRUD/deactivate/incoming stock/low-stock, order status flow + server recalculation + price snapshot + isolasi order Sales + insufficient stock & simulasi confirm bersamaan (available stock tidak pernah `< 0`), metrik dashboard & dispatch `ExportOrdersJob`, serta bulk mark-all-read notifications.
3. Update `progress.md` untuk `[STEP-08]`, lalu STOP.

---

## [STEP-09] `.env.example` & `README.md` (+ Cheat Sheet Tinker Ribuan Data & RBAC)

**Target files:** `.env.example`, `README.md`.

**Instruksi:**

1. `.env.example`: bersih tanpa secret asli (DB, queue driver, disk, Sanctum).
2. `README.md`: arsitektur, setup langkah demi langkah, tabel akun demo 3 role, penjelasan 1 hak akses Web/API + daftar endpoint API, cara run test & queue worker, asumsi & trade-off, daftar library & penggunaan AI tools.
3. Sertakan **Cheat Sheet `php artisan tinker`** siap copy-paste:

- Generate ribuan data (5.000 produk, 5.000 order + items, 10.000 movements) pakai `DB::disableQueryLog()` & chunking agar hemat memori.
- Create Role (`RoleService`).
- Create User + assign role + auto-sync (`UserService` / `PermissionUserService::sync()`).
- Create `PermissionAccess` (`saveWithBasicAll` + custom action), assign ke `PermissionRole`, `syncByRole()`.
- Toggle permission 1 user, cek `PermissionFail`, revoke token Sanctum, dan bulk mark-all-read notifications.

4. Update `progress.md` untuk `[STEP-09]`, lalu STOP.

---

## [STEP-10] BONUS (OPSIONAL — Kerjakan HANYA Setelah STEP-00 s.d. STEP-09 DONE)

**Real-time Low-Stock Notification (Laravel Reverb — Gratis / Open Source):**

1. Jalankan: `php artisan install:broadcasting` (pilih **Reverb**).
2. Buat `app/Notifications/LowStockNotification.php` (`via`: `['database', 'broadcast']`).
3. Trigger saat `StockMovementService` / `OrderService` menyebabkan `available_stock <= minimum_stock` (kirim ke admin/warehouse).
4. Pastikan frontend Vue listen private channel via Echo dan tombol Mark all as read tetap memakai `$user->unreadNotifications()->update(['read_at' => now()])`.
5. Catat command `php artisan reverb:start` di `README.md` dan update `progress.md`.
