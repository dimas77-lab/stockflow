# StockFlow — Progress Tracker

**Legenda Status:**
- `[ ] PENDING` — Belum dikerjakan
- `[~] PARTIAL` — Terpotong limit / file belum lengkap (lanjutkan file ini)
- `[x] DONE` — Selesai & jangan ditulis ulang
- `[!] FAILED` — Error / gagal karena limit (cek catatan error)
- `[-] SKIPPED` — Sudah ada & lengkap sejak awal

**Step Aktif Saat Ini:** `STEP-00`
**Last Updated:** `-`
**Catatan Resume / Error Terakhir:** `-`

---

## Ringkasan Tahap
| Step | Deskripsi | Status | Catatan |
|---|---|---|---|
| `STEP-00` | Setup `install:api`, Sanctum, ULID Users/Tokens/Passkeys, Notifications Table | `[ ] PENDING` | - |
| `STEP-01` | Config Fortify, Middleware Bootstrap & Inertia v3 Share | `[ ] PENDING` | - |
| `STEP-02` | `make:model -mfs`, Migrations (`*_create_...`), Enums & Models | `[ ] PENDING` | - |
| `STEP-03` | Services Layer — RBAC & User Management | `[ ] PENDING` | - |
| `STEP-04` | Services Layer — StockFlow Domain & ExportOrdersJob | `[ ] PENDING` | - |
| `STEP-05` | Middleware `PermissionCheck`, Policies, FormRequests & API Resources | `[ ] PENDING` | - |
| `STEP-06` | Controllers (Web & API terpisah) & Symmetric Routes | `[ ] PENDING` | - |
| `STEP-07A` | Frontend Inertia Vue — Layout, Auth, Dashboard & RBAC Admin | `[ ] PENDING` | - |
| `STEP-07B` | Frontend Inertia Vue — Products, Stock Movements & Dynamic Orders | `[ ] PENDING` | - |
| `STEP-08` | Factories, Seeders & Feature Tests | `[ ] PENDING` | - |
| `STEP-09` | `.env.example` & `README.md` (Tinker Cheat Sheet) | `[ ] PENDING` | - |
| `STEP-10` | *(BONUS Opsional)* Real-time Low-Stock Notification (Laravel Reverb) | `[ ] PENDING` | Skip sampai core selesai |

---

## Checklist Detail File per Step (Update oleh AI Setiap Selesai File/Step)

### [STEP-00]
- [ ] `php artisan install:api` executed
- [ ] `app/Models/User.php` (`HasApiTokens`, `HasUlids`, `@property string $id`)
- [ ] `config/sanctum.php` (`(string) env('SANCTUM_STATEFUL_DOMAINS', ...)`)
- [ ] `database/migrations/0001_01_01_000000_create_users_table.php` (ULID)
- [ ] `database/migrations/2024_01_01_000000_create_passkeys_table.php` (ULID, jika ada)
- [ ] `database/migrations/*_create_personal_access_tokens_table.php` (`ulidMorphs`)
- [ ] `resources/js/types/auth.ts` (atau `index.d.ts`, `User.id: string`)
- [ ] `app/Concerns/ProfileValidationRules.php` (`$userId: ?string`, jika ada)
- [ ] `php artisan make:notifications-table` & `ulidMorphs('notifiable')`

### [STEP-01]
- [ ] `config/fortify.php`
- [ ] `bootstrap/app.php`
- [ ] `app/Providers/FortifyServiceProvider.php`
- [ ] `app/Http/Middleware/EnsureFortifyFeatureEnabled.php`
- [ ] `app/Http/Middleware/HandleInertiaRequests.php`

### [STEP-02]
- [ ] Artisan `make:model` / `make:migration` / `make:enum` executed
- [ ] Migrations (`*_create_..._table.php` & `*_add_role_and_status_to_users_table.php`)
- [ ] Enums (`OrderStatus`, `StockMovementType`)
- [ ] Models (`Role`, `User`, `PermissionAccess`, `PermissionRole`, `PermissionUser`, `PermissionFail`, `Product`, `StockMovement`, `Order`, `OrderItem`, `ExportLog`)

### [STEP-03]
- [ ] `RoleService`, `PermissionAccessService`, `PermissionRoleService`, `PermissionUserService`, `PermissionFailService`, `UserService`

### [STEP-04]
- [ ] `ProductService`, `StockMovementService`, `OrderService`, `DashboardService`, `OrderExportService`, `ExportOrdersJob`

### [STEP-05]
- [ ] `PermissionCheck` middleware
- [ ] Policies (`UserPolicy`, `ProductPolicy`, `OrderPolicy`)
- [ ] FormRequests (`Auth/LoginRequest`, `Auth/RegisterRequest`, `UserRequest`, `RoleRequest`, `PermissionAccessRequest`, `ProductRequest`, `StockInRequest`, `OrderRequest`, `OrderExportRequest`)
- [ ] API Resources (`User`, `Role`, `PermissionAccess`, `PermissionFail`, `Product`, `StockMovement`, `Order`, `OrderItem`, `Dashboard`, `ExportLog`)

### [STEP-06]
- [ ] Web Controllers (`Dashboard`, `Product`, `StockMovement`, `Order`, `ReportExport`, `Notification`, `Admin/User`, `Admin/Role`, `Admin/PermissionAccess`, `Admin/PermissionFail`)
- [ ] API Controllers (`Auth`, `Dashboard`, `Product`, `StockMovement`, `Order`, `ReportExport`, `Notification`, `Admin/User`, `Admin/Role`, `Admin/PermissionAccess`, `Admin/PermissionFail`)
- [ ] `routes/web.php` & `routes/api.php`

### [STEP-07A]
- [ ] Layout & UI components (`AppLayout`, `Pagination`, `StatusBadge`, `EmptyState`, `ErrorAlert`, `LoadingSpinner`)
- [ ] `Auth/Login.vue`, `Dashboard/Index.vue`
- [ ] `Admin/Users`, `Admin/Roles`, `Admin/PermissionAccess`, `Admin/PermissionFail`

### [STEP-07B]
- [ ] `Products/Index.vue`, `Products/Form.vue`, `StockMovements/Index.vue`
- [ ] `Orders/Index.vue`, `Orders/Form.vue`, `Orders/Show.vue`

### [STEP-08]
- [ ] Factories (`Role`, `User`, `PermissionAccess`, `Product`, `StockMovement`, `Order`, `OrderItem`)
- [ ] Seeders (`RolePermissionSeeder`, `DemoDataSeeder`, `DatabaseSeeder`)
- [ ] Tests (`AuthAndPermissionTest`, `ProductStockTest`, `OrderFlowAndConcurrencyTest`, `DashboardAndExportTest`)

### [STEP-09]
- [ ] `.env.example`
- [ ] `README.md` (termasuk Cheat Sheet `php artisan tinker`)

### [STEP-10 BONUS]
- [ ] Reverb & `LowStockNotification` (opsional)