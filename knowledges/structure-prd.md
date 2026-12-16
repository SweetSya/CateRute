# PRD Struktur Folder, Arsitektur & Design System: KaterRute

**Versi:** 1.0  
**Referensi Terkait:**
- Product PRD: `knowledges/prd.md` (v1.4)
- Desain Database & Multi-Tenant: `knowledges/database.md`

**Stack Utama:**
- **Backend:** Laravel 13 (PHP 8.3+), Inertia Laravel v3, Laravel Wayfinder, Pest 5
- **Frontend:** Vue 3 (Composition API + `<script setup lang="ts">`), TypeScript, Inertia Vue v3, Tailwind CSS v4, **shadcn-vue** (`reka-ui` + `lucide-vue-next`), Vite+

---

## 1. Prinsip Arsitektur Umum

### 1.1 Alur Data & Tanggung Jawab Layer (Strict Separation)

```mermaid
flowchart LR
    Vue["Vue Page / Component\n(shadcn-vue + composables)"]
    Web["routes/web.php\n(Inertia Page Render)"]
    Api["routes/api.php\n(JSON Data & Mutations)"]
    Ctrl["Thin Controller\n(Web / Api)"]
    Req["FormRequest\n(Validation + kitchen_id Scope)"]
    Svc["Domain Service\n(Business Logic)"]
    Reuse["Reusable Services\n(FileManager, Routing, Maps, Tenant)"]
    Model["Eloquent Model\n(BelongsToKitchen Scope)"]

    Vue --> Web
    Vue --> Api
    Web --> Ctrl
    Api --> Ctrl
    Ctrl --> Req
    Ctrl --> Svc
    Svc --> Reuse
    Svc --> Model
```

### 1.2 Aturan Baku (Non-Negotiable Rules)

1. **Controller Selalu Tipis (*Thin Controller*):**
   - Controller **dilarang** berisi query Eloquent kompleks, kalkulasi bisnis, transaksi DB langsung, atau manipulasi file.
   - Tugas Controller hanya: validasi (via `FormRequest`), cek otorisasi (via `Policy`), panggil `Service`, lalu kembalikan `Inertia::render(...)` (di `Web`) atau `ApiResponseService` / `JsonResource` (di `Api`).
2. **Semua Logika Bisnis di `app/Services/`:**
   - Dipisahkan menjadi 2 kategori:
     - `app/Services/Reusable/` — *infrastructure & cross-cutting services* yang dapat dipakai ulang oleh seluruh modul (contoh: `FileManagerService`, `RoutingEngineService`, `CoordinateParserService`, `GoogleMapsUrlService`, `TenantContextService`, `ApiResponseService`).
     - `app/Services/Domain/` — logika bisnis spesifik per fitur (contoh: `CustomerService`, `SubscriptionService`, `DailyOrderService`, `DispatchService`).
3. **Isolasi Multi-Tenant (`kitchen_id`) di Setiap Lapisan:**
   - Database: semua model domain menggunakan trait `BelongsToKitchen` (*Global Scope* + auto-fill & lock `kitchen_id`).
   - Storage file: seluruh file lokal wajib berada di bawah namespace `kitchens/{kitchen_id}/...` dan **hanya** boleh diakses melalui `FileManagerService`.
   - Frontend: tidak pernah mengirim atau mempercayai `kitchen_id` dari state client; backend selalu membaca `kitchen_id` dari `auth()->user()->kitchen_id`.
4. **UI Selalu Menggunakan `shadcn-vue` + Unified `components/ui/`:**
   - Semua komponen form, modal, dropdown, badge, tabel, dan notifikasi wajib memakai komponen reusable di `resources/js/components/ui/` yang dibangun di atas **shadcn-vue**.
   - Dilarang menulis ulang styling `<input>`, `<select>`, atau `<button>` mentah di halaman `Pages/`.

---

## 2. Struktur Folder Backend (Laravel)

```text
app/
├── Enums/
│   ├── DailyOrderStatus.php
│   ├── DeliverySourceType.php
│   ├── DeliveryStatus.php
│   ├── DispatchBatchStatus.php
│   ├── DispatchZoneStatus.php
│   ├── KitchenOrderMode.php
│   ├── LabelFormat.php
│   ├── SubscriptionStatus.php
│   └── UserRole.php
│
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php
│   │   ├── Web/                                # Hanya render halaman Inertia & download/print view
│   │   │   ├── Auth/
│   │   │   │   └── AuthenticatedSessionController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── CustomerController.php
│   │   │   ├── SubscriptionController.php
│   │   │   ├── DailyOrderController.php
│   │   │   ├── KitchenSheetController.php
│   │   │   ├── DispatchController.php
│   │   │   ├── LabelController.php
│   │   │   ├── CourierController.php
│   │   │   └── SettingsController.php
│   │   └── Api/                                # Endpoint JSON untuk Vue composables (auth:web + tenant)
│   │       ├── KitchenSettingController.php
│   │       ├── TimeSlotController.php
│   │       ├── DietaryTagController.php
│   │       ├── SubscriptionPlanController.php
│   │       ├── TeamMemberController.php        # CRUD staf dapur & kurir per kitchen
│   │       ├── CustomerController.php
│   │       ├── CoordinateController.php        # Parse URL Share Location WA/GMaps
│   │       ├── SubscriptionController.php
│   │       ├── SubscriptionSkipController.php
│   │       ├── DailyOrderController.php
│   │       ├── KitchenSheetController.php
│   │       ├── DispatchController.php          # Generate zona, assign kurir, drag-drop, lock route
│   │       ├── CourierDeliveryController.php   # Tugas kurir hari ini & tandai terkirim
│   │       └── FileController.php              # Upload/serve file aman terisolasi per kitchen
│   │
│   ├── Middleware/
│   │   ├── EnsureKitchenActive.php             # Pastikan user punya kitchen_id & kitchen aktif
│   │   ├── EnsureUserRole.php                  # Proteksi route berdasarkan UserRole
│   │   └── HandleInertiaRequests.php           # Share auth.user, auth.kitchen (order_mode, timezone, dll.)
│   │
│   ├── Requests/                               # Dikelompokkan per modul; semua Rule::exists wajib scoped kitchen_id
│   │   ├── Auth/
│   │   ├── Customer/
│   │   ├── DailyOrder/
│   │   ├── Dispatch/
│   │   ├── Settings/
│   │   └── Subscription/
│   │
│   └── Resources/                              # JSON Resource konsisten untuk Api Controllers
│       ├── CustomerResource.php
│       ├── DailyOrderResource.php
│       ├── DeliveryResource.php
│       ├── DietaryTagResource.php
│       ├── DispatchBatchResource.php
│       ├── DispatchZoneResource.php
│       ├── KitchenResource.php
│       ├── SubscriptionResource.php
│       ├── TimeSlotResource.php
│       └── UserResource.php
│
├── Models/
│   ├── Concerns/
│   │   └── BelongsToKitchen.php                # Global Scope kitchen_id + creating/updating hooks
│   ├── Customer.php
│   ├── DailyOrder.php
│   ├── Delivery.php
│   ├── DietaryTag.php
│   ├── DispatchBatch.php
│   ├── DispatchZone.php
│   ├── Kitchen.php
│   ├── Subscription.php
│   ├── SubscriptionPlan.php
│   ├── SubscriptionSkip.php
│   ├── SubscriptionTimeSlot.php
│   ├── TimeSlot.php
│   └── User.php
│
├── Policies/
│   ├── CustomerPolicy.php
│   ├── DailyOrderPolicy.php
│   ├── DeliveryPolicy.php                      # Kurir hanya boleh update delivery di zona tugasnya
│   ├── DispatchBatchPolicy.php
│   ├── KitchenPolicy.php
│   └── SubscriptionPolicy.php
│
└── Services/
    ├── Reusable/                               # Core reusable services lintas modul
    │   ├── ApiResponseService.php
    │   ├── CoordinateParserService.php
    │   ├── FileManagerService.php
    │   ├── GoogleMapsUrlService.php
    │   ├── RoutingEngineService.php
    │   └── TenantContextService.php
    └── Domain/                                 # Business logic services
        ├── CourierDeliveryService.php
        ├── CustomerService.php
        ├── DailyOrderService.php
        ├── DietaryTagService.php
        ├── DispatchService.php
        ├── KitchenService.php
        ├── KitchenSheetService.php
        ├── LabelPrintService.php
        ├── SubscriptionPlanService.php
        ├── SubscriptionService.php
        ├── TeamMemberService.php
        └── TimeSlotService.php

routes/
├── web.php                                     # Route halaman Inertia & print views
├── api.php                                     # Route JSON internal (prefix /api/v1, auth session + tenant)
└── console.php
```

---

## 3. Spesifikasi Reusable Services (`app/Services/Reusable/`)

### 3.1 `FileManagerService` (Manajemen File Lokal Multi-Tenant)

Seluruh operasi file (upload logo dapur, foto bukti kirim/PoD, ekspor PDF/CSV sementara, dll.) **wajib** melewati `FileManagerService`. Tidak boleh ada pemanggilan `Storage::disk(...)` langsung di Controller atau Domain Service lain.

**Struktur Direktori Storage Lokal (Terisolasi per Tenant `kitchen_id`):**

```text
storage/app/
├── private/
│   └── kitchens/
│       └── {kitchen_id}/
│           ├── deliveries/                     # Foto PoD (Fase 2) / lampiran internal
│           │   └── {yyyy}/{mm}/{uuid}.{ext}
│           └── exports/                        # File ekspor PDF/CSV sementara
│               └── {uuid}.pdf
└── public/
    └── kitchens/
        └── {kitchen_id}/
            └── branding/                       # Logo dapur (jika diperlukan pada label/profil)
                └── {uuid}.{ext}
```

**Kontrak Method `FileManagerService`:**

| Method | Parameter | Return | Fungsi & Keamanan |
| :--- | :--- | :--- | :--- |
| `upload()` | `UploadedFile $file, string $folder, string $disk = 'local', ?int $kitchenId = null` | `array{path: string, disk: string, mime: string, size: int, original_name: string}` | Validasi MIME/ekstensi, sanitasi folder, generate nama UUID, simpan ke `kitchens/{kitchen_id}/{folder}/...`. |
| `replace()` | `?string $oldPath, UploadedFile $newFile, string $folder, string $disk = 'local', ?int $kitchenId = null` | `array{...}` | Upload file baru terlebih dulu, lalu hapus `$oldPath` (hanya jika lolos validasi tenant). |
| `exists()` | `string $path, string $disk = 'local', ?int $kitchenId = null` | `bool` | Cek kepemilikan prefix `kitchens/{kitchen_id}/` lalu cek eksistensi di disk. |
| `delete()` | `?string $path, string $disk = 'local', ?int $kitchenId = null` | `bool` | Verifikasi tenant prefix terlebih dulu sebelum menghapus file; aman jika `$path` null. |
| `getPublicUrl()` | `?string $path, ?int $kitchenId = null` | `?string` | Menghasilkan URL untuk disk `public` setelah memverifikasi kepemilikan tenant. |
| `servePrivate()` | `string $path, ?int $kitchenId = null` | `StreamedResponse` | Melayani file dari disk `local` (`private`) setelah validasi tenant (anti path traversal `..` & anti cross-kitchen → lempar `403/404`). |
| `assertBelongsToKitchen()` | `string $path, int $kitchenId` | `void` | Normalisasi path & pastikan diawali persis `kitchens/{kitchenId}/`, jika tidak lempar `AuthorizationException`. |

### 3.2 Reusable Services Lainnya

| Service | Tanggung Jawab Utama |
| :--- | :--- |
| **`TenantContextService`** | Mengambil `kitchenId()` dan `kitchen()` aktif dari user terautentikasi, cek mode dapur (`isSubscriptionEnabled()`, `isDailyOrderEnabled()`), serta helper validasi kepemilikan relasi. |
| **`CoordinateParserService`** | Mengekstrak `['latitude' => float, 'longitude' => float]` dari tautan *Share Location* WhatsApp / Google Maps (termasuk format `@lat,lng`, `?q=lat,lng`, `ll=lat,lng`, atau koordinat mentah), menghitung jarak **Haversine (km)**, dan menghitung **sudut polar (0–360°)** dari Titik 0 Dapur. |
| **`RoutingEngineService`** | Mesin *zero-cost routing* murni PHP: (1) **Sweep Algorithm + Haversine Capacitated Clustering** untuk membentuk zona dinamis (`max_boxes`, `max_stops`, `max_cluster_radius_km`), dan (2) **Nearest Neighbor + 2-opt** di dalam setiap zona mulai dari koordinat dapur. |
| **`GoogleMapsUrlService`** | Menghasilkan: (1) daftar URL *Multi-Stop Preview* `https://www.google.com/maps/dir/{hub}/{p1}/{p2}/...` yang otomatis dipecah per maksimal 9–10 titik, dan (2) URL navigasi 1-per-1 kurir `https://www.google.com/maps/dir/?api=1&destination={lat},{lng}`. |
| **`ApiResponseService`** | Menyeragamkan format respons JSON pada `routes/api.php`: `success($data, $message, $status, $meta)`, `created($data, $message)`, `paginated($paginator, $resourceClass)`, dan `error($message, $errors, $status)`. |

### 3.3 Konfigurasi Routing (`web.php` vs `api.php`)

- **`routes/web.php`:** Hanya untuk *page rendering* Inertia (`GET`) dan *print views* (stiker thermal/A4) + autentikasi login/logout.
- **`routes/api.php`:** Didaftarkan di `bootstrap/app.php` dengan prefix `/api/v1` dan middleware stack session (`web` / stateful cookie + `auth` + `EnsureKitchenActive`), sehingga Vue composables memanggil endpoint JSON secara aman dengan proteksi CSRF & session `kitchen_id` otomatis tanpa perlu manajemen API token manual.
- **Wayfinder:** Digunakan untuk menghasilkan typed route functions (`@/actions/` dan `@/routes/`) agar tidak ada hardcoded URL di Frontend.

---

## 4. Struktur Folder Frontend (`resources/js/`)

> **Catatan Konfigurasi Inertia + Linux:** Karena filesystem Linux bersifat *case-sensitive* dan konvensi proyek ini memakai huruf kapital **`resources/js/Pages/`**, konfigurasi `@inertiajs/vite` / `createInertiaApp({ resolve })` di `resources/js/app.ts` (dan `vite.config.ts`) wajib diarahkan eksplisit ke `./Pages/**/*.vue`.

```text
resources/js/
├── app.ts
├── Pages/                                  # Setiap halaman dikelompokkan per modul fitur
│   ├── Auth/
│   │   ├── login.vue
│   │   ├── api.ts
│   │   └── components/
│   │       └── LoginCard.vue
│   │
│   ├── Dashboard/
│   │   ├── index.vue
│   │   ├── api.ts
│   │   ├── skeletons.vue
│   │   └── components/
│   │       ├── SummaryStatsGrid.vue
│   │       └── ActiveBatchesCard.vue
│   │
│   ├── Customers/
│   │   ├── index.vue                       # Daftar pelanggan (search, filter, mobile card + desktop table)
│   │   ├── create.vue                      # Form tambah pelanggan + map picker / paste share loc
│   │   ├── edit.vue                        # Form ubah pelanggan
│   │   ├── show.vue                        # Detail profil, riwayat langganan & order harian
│   │   ├── api.ts                          # Typed API calls khusus modul Customers
│   │   ├── skeletons.vue                   # Skeleton loading list & form
│   │   └── components/
│   │       ├── CustomerForm.vue
│   │       ├── CustomerCard.vue            # Tampilan kartu mobile-first
│   │       └── LocationPickerField.vue     # Leaflet OSM + parser Share Loc WA
│   │
│   ├── Subscriptions/                      # Tampil jika order_mode = subscription | hybrid
│   │   ├── index.vue
│   │   ├── create.vue
│   │   ├── edit.vue
│   │   ├── show.vue                        # Termasuk kalender & kelola Skip hari/slot
│   │   ├── api.ts
│   │   ├── skeletons.vue
│   │   └── components/
│   │       ├── SubscriptionForm.vue
│   │       ├── SkipDayModal.vue
│   │       └── OperatingDaysPicker.vue
│   │
│   ├── DailyOrders/                        # Tampil jika order_mode = daily_order | hybrid
│   │   ├── index.vue                       # Filter tanggal & time slot + quick add order
│   │   ├── create.vue
│   │   ├── edit.vue
│   │   ├── api.ts
│   │   ├── skeletons.vue
│   │   └── components/
│   │       ├── DailyOrderForm.vue
│   │       ├── DailyOrderCard.vue
│   │       └── AddressOverrideSection.vue
│   │
│   ├── KitchenSheet/
│   │   ├── index.vue                       # Rekap masak per tanggal & time slot (standar vs pantangan)
│   │   ├── api.ts
│   │   ├── skeletons.vue
│   │   └── components/
│   │       ├── PortionBreakdownCard.vue
│   │       └── DietaryAlertList.vue
│   │
│   ├── Dispatch/
│   │   ├── index.vue                       # Auto-Zoning, assign kurir, drag-drop rute, Preview GMaps, Lock Route
│   │   ├── api.ts
│   │   ├── skeletons.vue
│   │   └── components/
│   │       ├── ZoneSummaryHeader.vue
│   │       ├── ZoneRouteCard.vue           # Daftar urut #01..#N + drag-and-drop + tombol Preview GMaps
│   │       └── AssignCourierSheet.vue
│   │
│   ├── Labels/
│   │   ├── index.vue                       # Preview & cetak stiker thermal (58/80mm, 50x30, 70x50) & A4 grid
│   │   ├── api.ts
│   │   ├── skeletons.vue
│   │   └── components/
│   │       ├── StickerLabelItem.vue
│   │       └── LabelFormatSelector.vue
│   │
│   ├── Courier/
│   │   ├── index.vue                       # Mode Kurir: Tugas hari ini (kartu urut #01..#N) / status Standby
│   │   ├── history.vue                     # Daftar selesai antar hari ini
│   │   ├── api.ts
│   │   ├── skeletons.vue
│   │   └── components/
│   │       ├── ActiveDeliveryCard.vue      # Tombol Navigasi 1 Tujuan, Chat WA, Selesai Antar
│   │       └── StandbyNotice.vue
│   │
│   └── Settings/
│       ├── index.vue                       # Tab: Profil Dapur & Mode, Time Slots, Pantangan, Paket, Tim/Kurir
│       ├── api.ts
│       ├── skeletons.vue
│       └── components/
│           ├── KitchenProfileTab.vue
│           ├── TimeSlotsTab.vue
│           ├── DietaryTagsTab.vue
│           ├── SubscriptionPlansTab.vue
│           └── TeamMembersTab.vue
│
├── composables/                            # Reusable reactive logic & API utilities
│   ├── useApi.ts                           # Wrapper HTTP standar (loading, errors, CSRF, abort, toast)
│   ├── useKitchen.ts                       # Akses auth.kitchen, order_mode, role & helper izin fitur
│   ├── useFormatter.ts                     # Format nominal Rp, angka, tanggal/jam, link wa.me
│   ├── useCoordinateParser.ts              # Helper preview ekstrak koordinat di sisi client
│   ├── useOfflineRouteCache.ts             # Cache localStorage daftar tugas kurir hari ini (ketahanan sinyal)
│   ├── useConfirm.ts                       # State helper untuk dialog konfirmasi hapus/kunci rute
│   └── useToast.ts                         # Helper notifikasi toast (sonner/shadcn)
│
├── components/
│   ├── ui/                                 # shadcn-vue primitives + Unified Reusable Components
│   │   ├── button/                         # --- Primitif shadcn-vue ---
│   │   ├── badge/
│   │   ├── card/
│   │   ├── checkbox/
│   │   ├── dialog/
│   │   ├── dropdown-menu/
│   │   ├── input/
│   │   ├── label/
│   │   ├── popover/
│   │   ├── select/
│   │   ├── separator/
│   │   ├── sheet/
│   │   ├── skeleton/
│   │   ├── sonner/
│   │   ├── switch/
│   │   ├── table/
│   │   ├── tabs/
│   │   ├── textarea/
│   │   │
│   │   ├── AppInput.vue                    # --- Unified Reusable Components (berbasis shadcn-vue) ---
│   │   ├── AppDropdown.vue                 # Single select, multi-select, searchable combobox
│   │   ├── AppTextarea.vue
│   │   ├── AppSwitch.vue
│   │   ├── AppCheckboxGroup.vue
│   │   ├── AppDatePicker.vue
│   │   ├── AppModal.vue                    # Auto-responsive: Dialog (desktop) & Bottom Sheet (mobile)
│   │   ├── AppConfirmDialog.vue
│   │   ├── AppEmptyState.vue
│   │   ├── AppStatCard.vue
│   │   └── AppPageHeader.vue
│   │
│   └── navigation/
│       ├── BottomNavBar.vue                # Fixed Bottom Navigation Bar khusus Mobile (< md)
│       ├── MobileMoreSheet.vue             # Bottom sheet untuk menu tambahan di Mobile
│       ├── SidebarNav.vue                  # Sidebar minimalis khusus Desktop (>= md)
│       └── TopBar.vue                      # Header kontekstual (nama dapur, badge mode, aksi cepat)
│
├── layouts/
│   ├── AppLayout.vue                       # Shell utama mobile-first (Admin & Tim Dapur)
│   ├── CourierLayout.vue                   # Shell ultra-ringan khusus Mode Kurir
│   ├── AuthLayout.vue                      # Layout halaman Login
│   └── PrintLayout.vue                     # Layout bersih `@media print` untuk cetak label
│
├── lib/
│   └── utils.ts                            # `cn()` helper untuk Tailwind merge & shadcn-vue
│
├── types/
│   ├── api.ts                              # ApiResponse<T>, PaginatedResponse<T>, ValidationErrors
│   ├── auth.ts                             # User, Kitchen, UserRole, KitchenOrderMode
│   ├── models.ts                           # Customer, Subscription, DailyOrder, DispatchBatch, Delivery, dll.
│   └── index.ts
│
├── actions/                                # Auto-generated oleh Laravel Wayfinder (jangan edit manual)
├── routes/                                 # Auto-generated oleh Laravel Wayfinder (jangan edit manual)
└── wayfinder/                              # Auto-generated oleh Laravel Wayfinder
```

### 4.1 Konvensi File di Dalam Setiap `Pages/{PageName}/`

| File | Peran & Aturan |
| :--- | :--- |
| `index.vue` | Halaman utama modul (daftar / workspace). Menggunakan `skeletons.vue` saat loading dan memanggil fungsi dari `api.ts`. |
| `create.vue`, `edit.vue`, `show.vue` | Halaman aksi spesifik (dibuat hanya bila modul memerlukannya). Form input di-share via `components/{Module}Form.vue` agar tidak duplikat. |
| `api.ts` | Menyimpan seluruh pemanggilan endpoint modul tersebut menggunakan Wayfinder + `useApi()` composable, dengan tipe input & output TypeScript yang eksplisit. |
| `skeletons.vue` | Komponen loading state berbasis shadcn `<Skeleton />` yang mencerminkan layout asli halaman (*zero layout shift*). |
| `components/*.vue` | Komponen lokal yang hanya dipakai oleh halaman tersebut. Jika mulai dipakai oleh >= 2 modul berbeda, pindahkan ke `resources/js/components/ui/`. |

### 4.2 Spesifikasi Komponen Unified `resources/js/components/ui/`

1. **`AppInput.vue` (1 Komponen Input Terpadu berbasis shadcn-vue):**
   - Mendukung prop `variant` / `type`:
     - `text` — teks biasa
     - `number` — angka bulat/desimal (validasi min/max/step, keyboard `inputmode="numeric"` / `"decimal"` di mobile)
     - `nominal` — format mata uang Rupiah otomatis (`Rp 150.000` saat tampil, `v-model` tetap mengembalikan `number` murni `150000`!)
     - `phone` — format nomor HP/WA Indonesia (normalisasi otomatis `08...` ↔ `628...`)
     - `email`, `password` (dengan tombol toggle *show/hide*), `search` (dengan ikon kaca pembesar & tombol *clear*), `date`, `time`
   - Props standar: `modelValue`, `label`, `placeholder`, `error`, `hint`, `prefix`, `suffix`, `required`, `disabled`.

2. **`AppDropdown.vue` (1 Komponen Dropdown Terpadu berbasis shadcn-vue):**
   - Mendukung mode:
     - `single` (dropdown standar berbasis shadcn `Select`)
     - `searchable` (combobox pencarian pelanggan / time slot berbasis shadcn `Popover`)
     - `multiple` (multi-select dengan badge chip untuk tag pantangan & pilihan time slot)
   - Props standar: `modelValue`, `options` (`{ label, value, description?, disabled? }[]`), `label`, `placeholder`, `error`, `searchable`, `multiple`, `clearable`.

3. **`AppModal.vue` (Responsive Modal / Bottom Sheet):**
   - Pada layar Desktop (`>= md`), otomatis merender shadcn **`Dialog`**.
   - Pada layar Mobile (`< md`), otomatis merender shadcn **`Sheet` (`side="bottom"`)** agar nyaman dioperasikan dengan satu ibu jari (*thumb-friendly*).

---

## 5. Design System & Panduan Visual (Simple Modern, Mobile-First)

### 5.1 Palet Warna Brand & Token CSS (Tailwind v4 + shadcn-vue)

Warna dasar aplikasi dibangun di atas 3 warna inti (**`#C41A25`**, **`#751A18`**, dan **`#FFFFFF`**) dengan sentuhan abu-abu netral lembut agar tampilan bersih, modern, dan tidak melelahkan mata saat operasional harian.

| Peran Token | Nilai Hex | Penggunaan Utama |
| :--- | :--- | :--- |
| **`--primary`** | `#C41A25` | Tombol aksi utama (*Generate Zona*, *Kunci Rute*, *Selesai Antar*), tab aktif *Bottom Nav Bar*, focus ring, badge aktif. |
| **`--primary-hover` / `--primary-dark`** | `#751A18` | State hover/pressed tombol primary, header aksen kartu utama, gradien halus pada banner/login, badge dark accent. |
| **`--primary-soft`** | `#FDF2F3` | Latar highlight halus (item aktif sidebar, alert info brand, pill background). |
| **`--background` / `--card`** | `#FFFFFF` | Latar utama kartu, modal, bottom navigation bar, dan area kerja bersih. |
| **`--surface-subtle`** | `#F8F9FA` | Latar kanvas halaman di belakang kartu putih agar hierarki kartu terlihat jelas tanpa shadow berat. |
| **`--border`** | `#E5E7EB` | Garis pemisah tipis pada card, input, dan divider. |
| **`--foreground`** | `#18181B` | Teks utama kontras tinggi. |
| **`--muted-foreground`** | `#6B7280` | Teks sekunder, label minor, timestamp, patokan tambahan. |
| **Status — Sukses** | `#16A34A` / `#F0FDF4` | Status `Terkirim`, `Aktif`, `Terkunci`. |
| **Status — Peringatan** | `#D97706` / `#FFFBEB` | Status `Pending`, `Zoned (Belum Dikunci)`, `Standby`. |
| **Status — Alergi / Bahaya** | `#DC2626` / `#FEF2F2` | Badge pantangan/alergi cetak tebal, aksi hapus/batal. |

**Implementasi CSS Tokens di `resources/css/app.css`:**

```css
:root {
    --background: #ffffff;
    --foreground: #18181b;
    --card: #ffffff;
    --card-foreground: #18181b;
    --popover: #ffffff;
    --popover-foreground: #18181b;
    --primary: #c41a25;
    --primary-foreground: #ffffff;
    --primary-dark: #751a18;
    --secondary: #f8f9fa;
    --secondary-foreground: #18181b;
    --muted: #f3f4f6;
    --muted-foreground: #6b7280;
    --accent: #fdf2f3;
    --accent-foreground: #751a18;
    --destructive: #c41a25;
    --destructive-foreground: #ffffff;
    --border: #e5e7eb;
    --input: #e5e7eb;
    --ring: #c41a25;
    --radius: 0.75rem;
}
```

### 5.2 Prinsip Layout *Mobile-First*

1. **Mobile (`< 768px`) — Prioritas Utama:**
   - **Fixed Bottom Navigation Bar (`BottomNavBar.vue`):**
     - Latar `#FFFFFF`, border atas tipis `#E5E7EB`, tinggi `64px` + `env(safe-area-inset-bottom)`.
     - Item aktif menggunakan warna ikon & teks **`#C41A25`** dengan indikator pil tipis di atasnya; item non-aktif `#6B7280`.
     - Area konten utama diberi `pb-20` agar tidak pernah tertutup bottom bar.
   - **Touch Target:** Seluruh tombol aksi utama minimal tinggi `44px` (`min-h-11`), khususnya tombol **Navigasi**, **Chat WA**, dan **Selesai Antar** di Mode Kurir.
   - **Data Presentation:** Daftar pelanggan, order, dan rute ditampilkan dalam format **Card List** yang ringkas dan mudah dipindai satu tangan di mobile, lalu otomatis menjadi **Table / Split View** di desktop (`>= md`).

2. **Peta Navigasi Bottom Bar per Role:**

| Role | Tab 1 | Tab 2 | Tab 3 | Tab 4 | Tab 5 |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Owner / Admin** | Beranda | Pesanan *(Langganan / Order)* | Dapur *(Kitchen Sheet)* | Rute *(Dispatch)* | Lainnya *(Sheet: Pelanggan, Label, Pengaturan)* |
| **Tim Dapur** | Kitchen Sheet | Label | Profil | — | — |
| **Kurir** | Tugas Hari Ini | Selesai | Profil | — | — |

3. **Desktop / Tablet (`>= 768px`):**
   - `BottomNavBar.vue` tersembunyi (`md:hidden`) dan digantikan oleh `SidebarNav.vue` kiri yang bersih (lebar `240px`, latar `#FFFFFF`, aksen aktif `#FDF2F3` + teks `#C41A25` / `#751A18`).
   - `TopBar.vue` menampilkan nama Dapur aktif, badge `order_mode` (*Langganan* / *Order Harian* / *Hybrid*), serta tombol aksi cepat.

---

## 6. Standar Pengujian & Kualitas Kode

- **Backend:**
  - Setiap Domain Service & Reusable Service (khususnya `FileManagerService`, `RoutingEngineService`, `CoordinateParserService`, dan `SubscriptionService`) wajib memiliki **Unit/Feature Test (Pest)**.
  - Wajib ada **Tenant Isolation Tests** yang membuktikan User dari Kitchen A tidak pernah dapat membaca, mengubah, menghapus, mengaitkan relasi ID, maupun mengakses file milik Kitchen B (`404` / `403`).
  - Format kode PHP selalu dirapikan dengan `vendor/bin/pint --dirty --format agent` dan dicek `composer run types:check` (PHPStan/Larastan).
- **Frontend:**
  - Wajib lolos `npm run types:check` (`vue-tsc --noEmit`) dan `npm run check` (`vp check`).
  - Semua pemanggilan route memanfaatkan hasil generate Wayfinder (`@/actions` atau `@/routes`) tanpa hardcode path string.

---

## 7. Daftar Dependensi yang Direncanakan (Untuk Tahap Implementasi)

Sebelum masuk ke coding frontend, paket berikut akan dipasang (menunggu persetujuan sebelum instalasi):
- **UI & shadcn-vue:** `reka-ui`, `lucide-vue-next`, `class-variance-authority`, `tw-animate-css`, `vue-sonner`
- **Peta Gratis (F-02):** `leaflet`, `@types/leaflet` (OpenStreetMap *zero-cost*)
- **Drag-and-Drop Rute (F-07):** `@vueuse/core` atau `vuedraggable` / sortable ringan untuk *override* urutan rute antar-titik & antar-zona.
