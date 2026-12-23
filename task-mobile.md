# Task Mobile / API Flow (StockFlow)

Dokumen ini merangkum **proses/alur** endpoint API (`routes/api.php`) dari route -> middleware -> request -> controller -> service/model -> response.  
Fokus hanya pada **proses**, bukan detail logic bisnis.

---

## 1. Gambaran Umum Alur API

1. **Client (mobile/web API consumer)** memanggil endpoint `api/*`.
2. **Route** (`routes/api.php`) mencocokkan URL + HTTP method, lalu mengarahkan ke controller action.
3. **Middleware** dijalankan:
   - Endpoint publik: tanpa auth (`login`, `register`).
   - Endpoint terlindungi: `auth:sanctum` + `permission.check`.
4. **FormRequest** (jika ada) memvalidasi input sebelum masuk method controller.
5. **Controller (thin)** menerima request, memanggil **Service** / Model yang dibutuhkan.
6. **Service** menjalankan proses utama (query, transaksi, simpan data, panggil service lain, dispatch job/notification, dsb).
7. **Controller** mengembalikan response:
   - JSON biasa (`message`, token, data tertentu), atau
   - **API Resource / Resource Collection** (`UserResource`, `ProductResource`, `OrderResource`, dll) dengan status code sesuai aksi.

---

## 2. Middleware & Akses

- `auth:sanctum`: memastikan request membawa token/session yang valid.
- `permission.check`: memastikan user punya izin akses route (berdasarkan mapping permission).
- Route admin berada di prefix `admin/*` (tetap dalam grup auth + permission).
- Endpoint `register` juga diproteksi feature flag: `fortify.feature:registration`.

---

## 3. Proses per Modul Endpoint

## A. Auth

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| POST | `/api/login` | `AuthController@login` | `LoginRequest` | Validasi input -> cek kredensial user -> pastikan user aktif -> buat Sanctum token -> load role user | JSON: `message`, `token`, `token_type`, `user` |
| POST | `/api/register` | `AuthController@register` | `RegisterRequest` (+ middleware `fortify.feature:registration`) | Validasi input -> `UserService::store()` -> buat Sanctum token -> load role user | JSON 201: `message`, `token`, `token_type`, `user` |
| POST | `/api/logout` | `AuthController@logout` | - | Ambil user dari request -> hapus current access token | JSON: `message` |

## B. Dashboard

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/dashboard` | `DashboardController@index` | - | Panggil `DashboardService::summary()` -> bungkus hasil ke `DashboardResource` | JSON resource dashboard (ringkasan penjualan/status order/produk low stock/top produk/export terbaru) |

## C. Products

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/products` | `ProductController@index` | Query params (`search`, `per_page`, `category`, `low_stock`, `is_active`, `sort_by`, `sort_dir`) | Ambil filter dari request -> `ProductService::paginate()` | JSON collection `ProductResource` (paginate) |
| POST | `/api/products` | `ProductController@store` | `ProductRequest` + file `image` (opsional) | Validasi -> `ProductService::store()` (simpan produk, handle image/initial stock via service terkait) | JSON 201 `ProductResource` |
| GET | `/api/products/{product}` | `ProductController@show` | Route model binding `Product` | Ambil model produk dari binding | JSON `ProductResource` |
| PUT/PATCH | `/api/products/{product}` | `ProductController@update` | `ProductRequest` + file `image` (opsional) | Validasi -> `ProductService::update()` | JSON `ProductResource` |
| DELETE | `/api/products/{product}` | `ProductController@destroy` | Route model binding `Product` | `ProductService::deactivate()` (nonaktifkan produk) | JSON: `message` |
| POST | `/api/products/{product}/stock-in` | `ProductController@stockIn` | `StockInRequest` | Validasi -> `StockMovementService::recordIncomingStock()` -> load relasi `product`, `user` | JSON 201 `StockMovementResource` |

## D. Stock Movements

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/stock-movements` | `StockMovementController@index` | Query params (`search`, `per_page`, `product_id`, `type`) | Ambil filter -> `StockMovementService::paginate()` | JSON collection `StockMovementResource` (paginate) |

## E. Orders

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/orders` | `OrderController@index` | Query params (`search`, `per_page`, `status`, `date_from`, `date_to`) | Tentukan konteks user (sales/own-only) -> `OrderService::paginate()` | JSON collection `OrderResource` (paginate) |
| POST | `/api/orders` | `OrderController@store` | `OrderRequest` | Validasi -> `OrderService::createDraft()` dengan `items` + `user_id` | JSON 201 `OrderResource` |
| GET | `/api/orders/{order}` | `OrderController@show` | Route model binding `Order` | Load relasi `user`, `items.product` | JSON `OrderResource` |
| PUT/PATCH | `/api/orders/{order}` | `OrderController@update` | `OrderRequest` | Validasi -> `OrderService::updateDraft()` | JSON `OrderResource` |
| POST | `/api/orders/{order}/confirm` | `OrderController@confirm` | - | Panggil `OrderService::confirm()`; jika domain error tangkap `DomainException` | JSON `OrderResource` (sukses) / JSON 422 `message` (gagal proses domain) |
| POST | `/api/orders/{order}/fulfil` | `OrderController@fulfil` | - | Panggil `OrderService::fulfil()`; jika domain error tangkap `DomainException` | JSON `OrderResource` (sukses) / JSON 422 `message` |
| POST | `/api/orders/{order}/cancel` | `OrderController@cancel` | - | Panggil `OrderService::cancel()`; jika domain error tangkap `DomainException` | JSON `OrderResource` (sukses) / JSON 422 `message` |

## F. Reports / Export Order

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/reports/orders/exports` | `ReportExportController@index` | Query `per_page` | Ambil daftar export log milik user login -> paginate | JSON collection `ExportLogResource` |
| POST | `/api/reports/orders/export` | `ReportExportController@store` | `OrderExportRequest` | Validasi -> `OrderExportService::queueExport()` (buat log export + antrikan job) | JSON 202 `ExportLogResource` |
| GET | `/api/reports/orders/export/{exportLog}/download` | `ReportExportController@download` | Route model binding `ExportLog` | Cek status/completion & keberadaan file -> ambil file dari storage local | File download (sukses) / JSON 409 atau 404 (belum siap / file tidak ada) |

## G. Notifications

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/notifications` | `NotificationController@index` | - | Ambil notifikasi user (paginate) + hitung unread | JSON: `data` (paginate notifications), `unread_count` |
| POST | `/api/notifications/mark-all-read` | `NotificationController@markAllAsRead` | - | Update massal unread notifications user menjadi read | JSON: `message` |
| POST | `/api/notifications/{notification}/read` | `NotificationController@markAsRead` | Param `notification` (id) | Cari notifikasi milik user -> mark as read | JSON: `message` |

## H. Admin - Users

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/admin/users` | `Admin\UserController@index` | Query `search`, `per_page` | `UserService::paginate()` | JSON collection `UserResource` |
| POST | `/api/admin/users` | `Admin\UserController@store` | `UserRequest` | Validasi -> `UserService::store()` | JSON 201 `UserResource` |
| GET | `/api/admin/users/{user}` | `Admin\UserController@show` | Route model binding `User` | Load relasi `role`, `permissionAccesses` | JSON `UserResource` |
| PUT/PATCH | `/api/admin/users/{user}` | `Admin\UserController@update` | `UserRequest` | Validasi -> `UserService::update()` | JSON `UserResource` |
| DELETE | `/api/admin/users/{user}` | `Admin\UserController@destroy` | Route model binding `User` | `UserService::deactivate()` | JSON: `message` |

## I. Admin - Roles

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/admin/roles` | `Admin\RoleController@index` | Query `search`, `per_page` | `RoleService::paginate()` | JSON collection `RoleResource` |
| POST | `/api/admin/roles` | `Admin\RoleController@store` | `RoleRequest` | Validasi -> `RoleService::store()` | JSON 201 `RoleResource` |
| GET | `/api/admin/roles/{role}` | `Admin\RoleController@show` | Route model binding `Role` | Load relasi `permissionAccesses` | JSON `RoleResource` |
| PUT/PATCH | `/api/admin/roles/{role}` | `Admin\RoleController@update` | `RoleRequest` | Validasi -> `RoleService::update()` | JSON `RoleResource` |
| DELETE | `/api/admin/roles/{role}` | `Admin\RoleController@destroy` | Route model binding `Role` | `RoleService::destroy()` | JSON: `message` |

## J. Admin - Permission Access

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/admin/permission-access` | `Admin\PermissionAccessController@index` | Query `search`, `per_page` | `PermissionAccessService::paginate()` | JSON collection `PermissionAccessResource` |
| POST | `/api/admin/permission-access` | `Admin\PermissionAccessController@store` | `PermissionAccessRequest` | Validasi -> `PermissionAccessService::store()` | JSON 201 `PermissionAccessResource` |
| GET | `/api/admin/permission-access/{permissionAccess}` | `Admin\PermissionAccessController@show` | Route model binding `PermissionAccess` | Load relasi `parent`, `children` | JSON `PermissionAccessResource` |
| PUT/PATCH | `/api/admin/permission-access/{permissionAccess}` | `Admin\PermissionAccessController@update` | `PermissionAccessRequest` | Validasi -> `PermissionAccessService::update()`; tangkap `DomainException` | JSON `PermissionAccessResource` / JSON 422 `message` |
| DELETE | `/api/admin/permission-access/{permissionAccess}` | `Admin\PermissionAccessController@destroy` | Route model binding `PermissionAccess` | `PermissionAccessService::destroy()`; tangkap `DomainException` | JSON `message` / JSON 422 `message` |
| POST | `/api/admin/permission-access/{permissionAccess}/toggle-role` | `Admin\PermissionAccessController@toggleRole` | Validate inline (`role_id`) | Validasi input -> `PermissionRoleService::toggleWithTree()` | JSON: `message` |
| POST | `/api/admin/permission-access/{permissionAccess}/toggle-user` | `Admin\PermissionAccessController@toggleUser` | Validate inline (`user_id`) | Validasi input -> `PermissionUserService::toggleWithTree()` | JSON: `message` |

## K. Admin - Permission Fails

| Method | Endpoint | Controller@Action | Request | Proses | Hasil Response |
|---|---|---|---|---|---|
| GET | `/api/admin/permission-fails` | `Admin\PermissionFailController@index` | Query `search`, `per_page` | `PermissionFailService::paginate()` | JSON collection `PermissionFailResource` |
| GET | `/api/admin/permission-fails/{permissionFail}` | `Admin\PermissionFailController@show` | Route model binding `PermissionFail` | Load relasi `user`, `permissionAccess` | JSON `PermissionFailResource` |
| DELETE | `/api/admin/permission-fails/{permissionFail}` | `Admin\PermissionFailController@destroy` | Route model binding `PermissionFail` | `PermissionFailService::destroy()` | JSON: `message` |

---

## 4. Catatan Proses Penting (Ringkas)

- **Controller tipis**: controller mostly meneruskan request ke service lalu mengembalikan Resource/JSON.
- **Validasi terpisah**: input utama divalidasi lewat FormRequest (`LoginRequest`, `ProductRequest`, `OrderRequest`, dll).
- **Service sebagai pusat proses**: paginate, create/update/deactivate, transaksi stok/order, export queue, summary dashboard, dsb.
- **Route Model Binding** digunakan untuk entity (`{product}`, `{order}`, `{user}`, `{role}`, `{permissionAccess}`, `{permissionFail}`, `{exportLog}`).
- **Response API konsisten**: data dibungkus Resource/Resource Collection; aksi tertentu mengembalikan `message`; error domain tertentu pada order/permission access dikembalikan sebagai JSON 422.
- **Proses async**: export order tidak diproses langsung penuh di request store, tetapi di-queue (`OrderExportService::queueExport()` -> job) lalu status/file diambil lewat endpoint index/download.
