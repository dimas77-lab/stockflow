# StockFlow - Progress Tracker

**Legenda Status:**

- `[ ] PENDING` - Belum dikerjakan
- `[~] PARTIAL` - Terpotong limit / file belum lengkap (lanjutkan file ini)
- `[x] DONE` - Selesai & jangan ditulis ulang
- `[!] FAILED` - Error / gagal karena limit (cek catatan error)
- `[-] SKIPPED` - Sudah ada & lengkap sejak awal

**Step Aktif Saat Ini:** `RBAC/UI follow-up (STEP-05/07A/08/09)`
**Last Updated:** `2026-12-22`
**Catatan Resume / Error Terakhir:** `RBAC diperketat: route tanpa PermissionAccess ditolak, akses web/API disinkronkan, demo memakai password acak. Test RBAC 7/34 lulus; type-check masih melaporkan error lama di file lain.`

---

## Ringkasan Tahap

| Step       | Deskripsi                                                                     | Status     | Catatan                                                                                        |
| ---------- | ----------------------------------------------------------------------------- | ---------- | ---------------------------------------------------------------------------------------------- |
| `STEP-00`  | Setup `install:api`, Sanctum, ULID Users/Tokens/Passkeys, Notifications Table | `[x] DONE` | ULID + Sanctum + notifications siap                                                            |
| `STEP-01`  | Config Fortify, Middleware Bootstrap & Inertia v3 Share                       | `[x] DONE` | registration off default, alias middleware, inertia share                                      |
| `STEP-02`  | `make:model -mfs`, Migrations (`*_create_...`), Enums & Models                | `[x] DONE` | migrations + enums + models + relations/casts                                                  |
| `STEP-03`  | Services Layer - RBAC & User Management                                       | `[x] DONE` | role/permission/user/fail/user services                                                        |
| `STEP-04`  | Services Layer - StockFlow Domain & ExportOrdersJob                           | `[x] DONE` | product/stock/order/dashboard/export + job                                                     |
| `STEP-05`  | Middleware `PermissionCheck`, Policies, FormRequests & API Resources          | `[x] DONE` | full RBAC middleware + fail-closed unknown route + API session                                 |
| `STEP-06`  | Controllers (Web & API terpisah) & Symmetric Routes                           | `[x] DONE` | web inertia + api sanctum + symmetric routes                                                   |
| `STEP-07A` | Frontend Inertia Vue - Layout, Auth, Dashboard & RBAC Admin                   | `[x] DONE` | UI permission role/user, slug otomatis, dan panduan fitur                                      |
| `STEP-07B` | Frontend Inertia Vue - Products, Stock Movements & Dynamic Orders             | `[x] DONE` | products/stock movements/orders pages + dynamic order form                                     |
| `STEP-08`  | Factories, Seeders & Feature Tests                                            | `[x] DONE` | Mapping route-role-user disinkronkan; akun demo memakai password acak sekali tampil            |
| `STEP-09`  | `.env.example` & `README.md` (Tinker Cheat Sheet)                             | `[x] DONE` | dokumentasi akses akun dengan email login dan password acak, tanpa password tetap              |
| `STEP-10`  | _(BONUS Opsional)_ Real-time Low-Stock Notification (Laravel Reverb)          | `[x] DONE` | Notifikasi database + broadcast, private channel Echo, threshold alert, dan dokumentasi Reverb |

---

## Checklist Detail File per Step (Update oleh AI Setiap Selesai File/Step)

### [STEP-00]

- [x] `php artisan install:api` executed (timeout saat output; Sanctum sudah terpasang, config/migration/routes disiapkan)
- [x] `app/Models/User.php` (`HasApiTokens`, `HasUlids`, `@property string $id`)
- [x] `config/sanctum.php` (`(string) env('SANCTUM_STATEFUL_DOMAINS', ...)`)
- [x] `database/migrations/0001_01_01_000000_create_users_table.php` (ULID)
- [x] `database/migrations/2024_01_01_000000_create_passkeys_table.php` (ULID, ada)
- [x] `database/migrations/2019_12_14_000001_create_personal_access_tokens_table.php` (`ulidMorphs`)
- [x] `resources/js/types/auth.ts` (`User.id: string`)
- [x] `app/Concerns/ProfileValidationRules.php` (`$userId: ?string`)
- [x] `php artisan make:notifications-table` & `ulidMorphs('notifiable')`
- [x] `routes/api.php` dibuat & `bootstrap/app.php` di-wire ke `api.php` (bagian install:api)

### [STEP-01]

- [x] `config/fortify.php` (`Features::registration()` dinonaktifkan default)
- [x] `bootstrap/app.php` (alias `permission.check` & `fortify.feature`)
- [x] `app/Providers/FortifyServiceProvider.php` (register view/action hanya saat registration enabled)
- [x] `app/Http/Middleware/EnsureFortifyFeatureEnabled.php`
- [x] `app/Http/Middleware/HandleInertiaRequests.php` (share auth.user/permissions/unreadNotificationsCount/features.registrationEnabled/flash)
- [x] `app/Http/Middleware/PermissionCheck.php` (stub pass-through; full logic STEP-05)

### [STEP-02]

- [x] Artisan `make:model` / `make:migration` / `make:enum` executed
- [x] Migrations (`*_create_roles_table.php`, `*_add_role_and_status_to_users_table.php`, `*_create_permission_accesses_table.php`, `*_create_permission_roles_table.php`, `*_create_permission_users_table.php`, `*_create_permission_fails_table.php`, `*_create_products_table.php`, `*_create_stock_movements_table.php`, `*_create_orders_table.php`, `*_create_order_items_table.php`, `*_create_export_logs_table.php`)
- [x] Enums (`app/Enums/OrderStatus.php`, `app/Enums/StockMovementType.php`)
- [x] Models (`Role`, `User` updated, `PermissionAccess`, `PermissionRole`, `PermissionUser`, `PermissionFail`, `Product`, `StockMovement`, `Order`, `OrderItem`, `ExportLog`)

### [STEP-03]

- [x] `app/Services/RoleService.php`
- [x] `app/Services/PermissionAccessService.php` (child number/full route-name/full name + saveWithBasicAll/custom/checkHasChild)
- [x] `app/Services/PermissionRoleService.php` (toggleWithTree + assignByRouteNames)
- [x] `app/Services/PermissionUserService.php` (sync, syncByRole, toggleWithTree, getUserRouteNames)
- [x] `app/Services/PermissionFailService.php` (record firstOrCreate + hits increment)
- [x] `app/Services/UserService.php` (CRUD/deactivate, inject PermissionUserService, createUserWithRole)

### [STEP-04]

- [x] `app/Services/ProductService.php` (paginate filter/sort allowlist, store/update/deactivate, image public disk, initial stock via StockMovementService)
- [x] `app/Services/StockMovementService.php` (recordMovement in caller tx, recordIncomingStock tx+lockForUpdate, paginate eager load)
- [x] `app/Services/OrderService.php` (paginate own-only option, draft create/update server totals+snapshots, confirm/fulfil/cancel tx+ordered product locks+movements)
- [x] `app/Services/DashboardService.php` (today sales, status counts, low stock, top 5 month)
- [x] `app/Services/OrderExportService.php` (queue export, CSV chunked stream, minimal XLSX writer)
- [x] `app/Jobs/ExportOrdersJob.php`

### [STEP-05]

- [x] `app/Http/Middleware/PermissionCheck.php` (null-safe route, normalize `api.`, allowlist, super-admin bypass, PermissionUser check, record 403/404 via PermissionFailService)
- [x] Route bernama tanpa `PermissionAccess` ditolak 404; API same-origin memakai session Sanctum
- [x] Policies (`app/Policies/UserPolicy.php`, `ProductPolicy.php`, `OrderPolicy.php`)
- [x] FormRequests (`Auth/LoginRequest`, `Auth/RegisterRequest`, `UserRequest`, `RoleRequest`, `PermissionAccessRequest`, `ProductRequest`, `StockInRequest`, `OrderRequest`, `OrderExportRequest`)
- [x] API Resources (`UserResource`, `RoleResource`, `PermissionAccessResource`, `PermissionFailResource`, `ProductResource`, `StockMovementResource`, `OrderResource`, `OrderItemResource`, `DashboardResource`, `ExportLogResource`)

### [STEP-06]

- [x] Web Controllers (`Web/DashboardController`, `Web/ProductController`, `Web/StockMovementController`, `Web/OrderController`, `Web/ReportExportController`, `Web/NotificationController` bulk mark-all-read, `Web/Admin/UserController`, `Web/Admin/RoleController`, `Web/Admin/PermissionAccessController`, `Web/Admin/PermissionFailController`)
- [x] API Controllers (`Api/AuthController` login/register/logout Sanctum, `Api/DashboardController`, `Api/ProductController`, `Api/StockMovementController`, `Api/OrderController`, `Api/ReportExportController`, `Api/NotificationController`, `Api/Admin/UserController`, `Api/Admin/RoleController`, `Api/Admin/PermissionAccessController`, `Api/Admin/PermissionFailController`)
- [x] `routes/web.php` & `routes/api.php` (simetris, permission.check, required endpoints + notifications endpoints)

### [STEP-07A]

- [x] Layout & UI components (AppSidebar updated with dropdown menus/notifications, Pagination, StatusBadge, EmptyState, ErrorAlert, LoadingSpinner, usePermissions)
- [x] Ikon bantuan tujuan/cara pakai di halaman aplikasi dan autentikasi; Permission Access dapat mengatur role/user; slug role otomatis
- [x] uth/Login.vue (existing starter, compatible with Fortify; not rewritten)
- [x] Dashboard/Index.vue (summary cards, low stock, top products, export queue/status/download)
- [x] Admin/Users (Index.vue, Form.vue)
- [x] Admin/Roles (Index.vue, Form.vue)
- [x] Admin/PermissionAccess (Index.vue role toggle via API tree toggle, Form.vue)
- [x] Admin/PermissionFail (Index.vue)

### [STEP-07B]

- [x] Products/Index.vue (search debounce, category/low-stock filter, sort, pagination, low-stock highlight, stock-in modal, edit/deactivate)
- [x] Products/Form.vue (create/edit + image preview; stock locked on edit)
- [x] StockMovements/Index.vue
- [x] Orders/Index.vue
- [x] Orders/Form.vue (dynamic add/remove item rows tanpa reload, live subtotal/grand total)
- [x] Orders/Show.vue (snapshot item pricing, status timeline, action buttons by role/status + error state)

### [STEP-08]

- [x] Factories (`Role`, `User`, `PermissionAccess`, `Product`, `StockMovement`, `Order`, `OrderItem`)
- [x] Seeders (`RolePermissionSeeder`, `DemoDataSeeder`, `DatabaseSeeder`) dengan 3 role, hierarki izin, akun demo, low-stock, movement, dan order semua status
- [x] Seeder membentuk mapping route→role→user; akun demo memakai password acak 32 karakter yang dicetak satu kali dan dilewati di production
- [x] Tests (`AuthAndPermissionTest`, `ProductStockTest`, `OrderFlowAndConcurrencyTest`, `DashboardAndExportTest`)
- [x] Validasi target: 10 tests / 67 assertions lulus; migrasi dan seeder berhasil
- [!] Suite penuh: 11 tes lama gagal karena manifest Vite tidak tersedia di lingkungan kerja

### [STEP-09]

- [x] `.env.example` (SQLite, MySQL alternatif, database queue, public disk, Sanctum domains; tanpa secret)
- [x] `README.md` (arsitektur, setup, akun demo dengan email login + password acak, route permission Web/API, endpoint API, test, queue worker, asumsi/trade-off, library/AI tooling, Tinker cheat sheet)
- [x] Tinker examples: batch 5.000 products, 5.000 orders/items, 10.000 stock movements; CRUD role/user/permission, permission sync/toggle, fail inspection, Sanctum token revoke, bulk mark-read

### [STEP-10 BONUS]

- [x] Reverb config, private user channel, `LowStockNotification` database + broadcast
- [x] Alert threshold crossing setelah commit untuk user aktif admin/super-admin dan warehouse; warehouse mendapat permission notifikasi
- [x] Echo listener memperbarui badge/list; dokumentasi `php artisan reverb:start`
- [x] Validasi terarah: 7 tests / 45 assertions; `composer audit` dan `npm audit --omit=dev` bersih
- [!] Build frontend tidak dapat menyelesaikan `fonts.bunny.net` karena DNS/network; type-check melaporkan error yang sudah ada di file lain, bukan file Echo/sidebar yang diubah
