# Roadmap Pengembangan: KaterRute (CateRute)

**Versi:** 1.0  
**Referensi Utama:**
- Product PRD: `knowledges/prd.md` (v1.4)
- Desain Database & Multi-Tenant: `knowledges/database.md`
- Struktur Folder, Arsitektur & Design System: `knowledges/structure-prd.md` (v1.0)

> **Konvensi Tracking:** Rencana detail per fase dapat dipecah ke `knowledges/plan/` sebelum dieksekusi, lalu dipindahkan ke `knowledges/done/` setelah seluruh *Definition of Done* (termasuk test Pest, PHPStan, Pint, dan Vue typecheck) lulus.

---

## Ringkasan Visual Alur Fase (MVP → Launch)

```mermaid
flowchart TD
    F0["Fase 0: Fondasi Backend, DB Multi-Tenant & Reusable Services"]
    F1["Fase 1: Fondasi FE (shadcn-vue, Tema #C41A25), Layouts Mobile-First & Auth"]
    F2["Fase 2: Master Konfigurasi Dapur & Tim/Kurir (F-01)"]
    F3["Fase 3: Pelanggan & Map Picker OSM / Share Loc WA (F-02)"]
    F4["Fase 4: Dual Model Pesanan — Langganan+Skip (F-03, F-04) & Order Harian (F-03B)"]
    F5["Fase 5: Sinkronisasi Harian & Kitchen Sheet (F-05)"]
    F6["Fase 6: Auto-Zoning, Optimasi Rute Haversine, Preview GMaps & Lock Route (F-06..F-08)"]
    F7["Fase 7: Cetak Label (F-09, F-10), Mode Kurir (F-11) & Dashboard Monitoring"]
    F8["Fase 8: PWA, Audit Keamanan Multi-Tenant & MVP QA Gate"]

    F0 --> F1 --> F2 --> F3 --> F4 --> F5 --> F6 --> F7 --> F8
```

---

## Fase 0 — Fondasi Database Multi-Tenant & Reusable Core Services

**Status:** `[ ] Belum Mulai`  
**Target:** Seluruh skema 15 tabel, isolasi tenant `kitchen_id`, arsitektur `api.php`, dan *Reusable Services* inti siap dan teruji secara otomatis sebelum masuk ke UI.

### Deliverables
- **Database & Models:**
  - Buat 15 migrasi sesuai urutan di `knowledges/database.md` (`kitchens` s/d `deliveries`).
  - Buat 9 PHP Backed Enum (`KitchenOrderMode`, `UserRole`, `LabelFormat`, `SubscriptionStatus`, `DailyOrderStatus`, `DeliverySourceType`, `DispatchBatchStatus`, `DispatchZoneStatus`, `DeliveryStatus`).
  - Buat trait `App\Models\Concerns\BelongsToKitchen` (*Global Scope* `kitchen_id`, auto-fill saat `creating`, blokir ubah `kitchen_id` saat `updating`).
  - Buat seluruh Eloquent Model, Factory, dan `DatabaseSeeder` demo (2 dapur terpisah: Kitchen A `hybrid` dan Kitchen B `daily_order` untuk uji lintas dapur).
- **Routing & Middleware:**
  - Aktifkan `routes/api.php` (`/api/v1`) pada `bootstrap/app.php` dengan session auth stateful + CSRF.
  - Buat middleware `EnsureKitchenActive` dan `EnsureUserRole`, serta share `auth.user` dan `auth.kitchen` via `HandleInertiaRequests`.
- **Reusable Services (`app/Services/Reusable/`):**
  - `TenantContextService`
  - `FileManagerService` (penyimpanan lokal terisolasi `kitchens/{kitchen_id}/...`, method `upload`, `replace`, `exists`, `delete`, `getPublicUrl`, `servePrivate`, `assertBelongsToKitchen`) + `Api\FileController`
  - `ApiResponseService`
  - `CoordinateParserService` (ekstrak `lat,lng` dari URL Share Loc WA/GMaps + rumus Haversine & Polar Angle)
  - `GoogleMapsUrlService` (Preview Multi-Stop chunk <=10 titik & Single-Stop Kurir)

### Definition of Done (DoD)
- [ ] `php artisan migrate:fresh --seed` berjalan mulus tanpa error.
- [ ] Pest test membuktikan isolasi `BelongsToKitchen` (Kitchen A tidak dapat membaca/mengubah record Kitchen B).
- [ ] Pest test `FileManagerService` membuktikan upload, replace, delete, dan penolakan *cross-kitchen* & *path traversal* (`403`/`404`).
- [ ] Unit test `CoordinateParserService` dan `GoogleMapsUrlService` lulus untuk berbagai format tautan Google Maps/WA dan chunking >10 titik.
- [ ] `vendor/bin/pint --dirty --format agent` & `composer run types:check` lulus tanpa error.

---

## Fase 1 — Fondasi Frontend, Design System (`#C41A25` / `#751A18` / `#FFF`) & Auth

**Status:** `[ ] Belum Mulai`  
**Target:** Kerangka Frontend siap pakai dengan **shadcn-vue**, komponen `ui/` terpadu, navigasi **mobile-first** (*bottom nav bar*), dan halaman Login terikat dapur.

### Deliverables
- **Konfigurasi & Dependensi Frontend** *(instalasi setelah persetujuan)*:
  - Pasang `reka-ui`, `lucide-vue-next`, `class-variance-authority`, `tw-animate-css`, `vue-sonner`.
  - Konfigurasi resolver Inertia & Vite agar mendukung direktori kapital `resources/js/Pages/` (aman di Linux *case-sensitive*).
  - Pasang CSS tokens warna brand (`#C41A25`, `#751A18`, `#FFFFFF`) di `resources/css/app.css`.
- **Unified Reusable UI (`resources/js/components/ui/`):**
  - Primitif shadcn-vue inti (`button`, `card`, `badge`, `dialog`, `sheet`, `select`, `popover`, `input`, `label`, `textarea`, `switch`, `checkbox`, `tabs`, `table`, `skeleton`, `sonner`, `separator`, `dropdown-menu`).
  - Wrapper reusable: `AppInput.vue` (`text`, `number`, `nominal` Rp auto-format, `phone`, `email`, `password`, `search`, `date`, `time`), `AppDropdown.vue` (`single`, `searchable`, `multiple`), `AppTextarea.vue`, `AppSwitch.vue`, `AppCheckboxGroup.vue`, `AppDatePicker.vue`, `AppModal.vue` (Dialog di desktop, Bottom Sheet di mobile), `AppConfirmDialog.vue`, `AppEmptyState.vue`, `AppStatCard.vue`, `AppPageHeader.vue`.
- **Composables & Layouts:**
  - `useApi.ts`, `useKitchen.ts`, `useFormatter.ts`, `useConfirm.ts`, `useToast.ts`.
  - `AppLayout.vue` (`BottomNavBar.vue`, `MobileMoreSheet.vue`, `SidebarNav.vue`, `TopBar.vue`), `CourierLayout.vue`, `AuthLayout.vue`, `PrintLayout.vue`.
- **Autentikasi Multi-Tenant:**
  - `Pages/Auth/login.vue` + `api.ts` + `Web\Auth\AuthenticatedSessionController`.
  - Redirect otomatis pasca login berdasarkan `role`: `courier` → `/courier`, `kitchen_staff` → `/kitchen-sheet`, `owner`/`admin` → `/dashboard`.

### Definition of Done (DoD)
- [ ] Login berhasil mengikat sesi ke `user.kitchen_id`; user dari dapur tidak aktif ditolak.
- [ ] Bottom Navigation Bar tampil rapi di viewport mobile (`360px`–`767px`) dan berpindah ke Sidebar di desktop (`>= 768px`).
- [ ] `AppInput` (terutama mode `nominal` & `phone`) dan `AppDropdown` berfungsi penuh dengan validasi error dari Laravel.
- [ ] `npm run types:check`, `npm run check`, `npm run build`, dan Pest Auth tests lulus.

---

## Fase 2 — Master Konfigurasi Dapur & Manajemen Tim/Kurir (F-01)

**Status:** `[ ] Belum Mulai`  
**Target:** Admin/Owner dapat mengatur penuh profil dapur, model operasional, koordinat Hub Titik 0, *Time Slots*, tag pantangan, template paket, dan akun staf/kurir.

### Deliverables
- **Backend (`Services/Domain/` + `Controllers/Web|Api` + `Requests` + `Resources`):**
  - `KitchenService`: update profil dapur, logo (via `FileManagerService`), `order_mode` (`subscription` / `daily_order` / `hybrid`), koordinat Hub (`lat,lng`), jam cutoff, parameter Auto-Zoning, format label default.
  - `TimeSlotService`: CRUD kloter waktu (`PAGI`, `SIANG`, `SORE`) + `sort_order`.
  - `DietaryTagService`: CRUD master tag alergi/pantangan.
  - `SubscriptionPlanService`: CRUD template paket langganan (5/10/20 hari).
  - `TeamMemberService`: CRUD akun `admin`, `kitchen_staff`, `courier` (termasuk `courier_code` & kapasitas override) yang otomatis terikat `kitchen_id`.
- **Frontend (`Pages/Settings/`):**
  - `index.vue`, `api.ts`, `skeletons.vue`, dan komponen tab (`KitchenProfileTab`, `TimeSlotsTab`, `DietaryTagsTab`, `SubscriptionPlansTab`, `TeamMembersTab`).

### Definition of Done (DoD)
- [ ] Perubahan `order_mode` langsung menyesuaikan menu navigasi yang tampil (misal tab Langganan disembunyikan pada mode `daily_order`).
- [ ] Seluruh endpoint CRUD lolos Pest feature test termasuk uji proteksi *cross-kitchen* & *unique* per `kitchen_id`.

---

## Fase 3 — Profil Pelanggan & Map Picker Zero-Cost (F-02)

**Status:** `[ ] Belum Mulai`  
**Target:** Admin dapat mengelola database pelanggan beserta koordinat akurat tanpa biaya API peta (Leaflet + OpenStreetMap + parser Share Location WA).

### Deliverables
- **Dependensi Frontend:** Pasang `leaflet` & `@types/leaflet` *(setelah persetujuan)*.
- **Backend:**
  - `CustomerService`, `CustomerController` (Web & Api), `CustomerPolicy`, `CustomerRequest`, `CustomerResource`.
  - `Api\CoordinateController` untuk mem-parse URL *Share Location* WhatsApp / Google Maps (termasuk menangani short-link redirect bila diperlukan).
- **Frontend (`Pages/Customers/`):**
  - `index.vue` (pencarian cepat nama/WA, card list di mobile, tabel di desktop), `create.vue`, `edit.vue`, `show.vue`, `api.ts`, `skeletons.vue`.
  - `components/LocationPickerField.vue`: pin peta interaktif OSM + kolom paste link Share Location WA yang langsung memindahkan pin & mengisi `lat,lng`.
  - Input tag pantangan default via `AppDropdown` (`multiple`) + `dietary_notes`.

### Definition of Done (DoD)
- [ ] Paste link Share Location WA / Google Maps mengisi `latitude` & `longitude` akurat dan menggerakkan marker peta.
- [ ] Validasi menolak `dietary_tag_ids` milik dapur lain (`422`).
- [ ] Pest feature tests CRUD pelanggan & isolasi tenant lulus.

---

## Fase 4 — Dual Model Pesanan: Langganan + Skip (F-03, F-04) & Order Harian / PO (F-03B)

**Status:** `[ ] Belum Mulai`  
**Target:** Kedua sumber pesanan (pelanggan tetap langganan & order harian berbasis PO) berjalan mulus dan siap masuk ke operasional harian.

### Deliverables
- **4A — Langganan Tetap & Skip (F-03, F-04):**
  - Backend: `SubscriptionService` (buat/edit langganan dengan >1 *Time Slot* & porsi berbeda per slot, `operating_days`, kalkulasi `end_date` per slot; tambah/batalkan `subscription_skips` per slot atau seharian dengan *auto-extend* `end_date`).
  - Frontend: `Pages/Subscriptions/` (`index.vue`, `create.vue`, `edit.vue`, `show.vue`, `api.ts`, `skeletons.vue`, `components/SubscriptionForm.vue`, `SkipDayModal.vue`, `OperatingDaysPicker.vue`).
- **4B — Order Harian / PO (F-03B):**
  - Backend: `DailyOrderService` (CRUD order per `order_date` & `time_slot_id`, `menu_name`, `portions`, `daily_order_dietary_tag`, `status` `pending/confirmed/cancelled`, serta *override* alamat/patokan/koordinat sementara).
  - Frontend: `Pages/DailyOrders/` (`index.vue` dengan filter tanggal & kloter + tombol *Quick Add*, `create.vue`, `edit.vue`, `api.ts`, `skeletons.vue`, `components/DailyOrderForm.vue`, `AddressOverrideSection.vue`).

### Definition of Done (DoD)
- [ ] Unit & feature test membuktikan: skip 1 slot saja hanya memperpanjang `end_date` slot tersebut +1 hari operasional; skip seharian memperpanjang semua slot aktif.
- [ ] Order harian otomatis mem-prefill pantangan pelanggan namun bisa diubah khusus untuk order hari itu saja tanpa mengubah profil pelanggan.
- [ ] Semua relasi (`customer_id`, `time_slot_id`, `subscription_plan_id`, `dietary_tag_ids`) tervalidasi dalam `kitchen_id` yang sama.

---

## Fase 5 — Sinkronisasi Harian & Daftar Produksi Dapur / Kitchen Sheet (F-05)

**Status:** `[ ] Belum Mulai`  
**Target:** Tim dapur & admin mendapatkan rekap masakan harian otomatis per *Time Slot* yang menyatukan seluruh pesanan aktif (Langganan + Order Harian) dengan rincian pantangan anti *human error*.

### Deliverables
- **Backend:**
  - `DispatchService::syncBatchDeliveries(Carbon $date, TimeSlot $slot)`: membuat/memperbarui `dispatch_batches` (`draft`) dan menyinkronkan `deliveries` dari `subscription_time_slots` aktif (minus `subscription_skips`) dan/atau `daily_orders` (`confirmed`) sesuai `kitchen.order_mode`, lengkap dengan snapshot profil, menu, dan pantangan.
  - `KitchenSheetService`: agregasi total kotak per kloter, breakdown per `menu_name_snapshot` (bila ada), jumlah porsi menu standar vs rincian setiap tag pantangan & catatan khusus.
  - `KitchenSheetController` (Web & Api).
- **Frontend (`Pages/KitchenSheet/`):**
  - `index.vue`, `api.ts`, `skeletons.vue`, `components/PortionBreakdownCard.vue`, `DietaryAlertList.vue`.
  - Desain ramah layar dapur/tablet: angka total porsi besar, badge pantangan kontras tinggi, tombol *Refresh Sync*.

### Definition of Done (DoD)
- [ ] Sinkronisasi bersifat idempoten (dipanggil berkali-kali tidak menghasilkan duplikat `deliveries`).
- [ ] Penambahan `skip` atau pembatalan `daily_order` sebelum batch dikunci otomatis menghapus/membatalkan baris `deliveries` terkait.
- [ ] Pest test memverifikasi rekap akurat pada ketiga `order_mode`: `subscription`, `daily_order`, dan `hybrid`.

---

## Fase 6 — Auto-Zoning, Optimasi Rute Haversine, Preview GMaps & Lock Route (F-06, F-07, F-08)

**Status:** `[ ] Belum Mulai`  
**Target:** Mesin *zero-cost routing* otomatis membentuk jumlah zona seefisien mungkin, mengurutkan rute terdekat-ke-terjauh di tiap zona, memungkinkan override manual, preview di Google Maps, dan mengunci rute.

### Deliverables
- **Dependensi Frontend:** Pasang utilitas *drag-and-drop* ringan (`@vueuse/core` / sortable) *(setelah persetujuan)*.
- **Backend:**
  - `RoutingEngineService`:
    - **Sweep Algorithm (Polar Angle dari Hub Dapur) + Haversine Capacitated Clustering** mematuhi batas `max_boxes_per_zone`, `max_stops_per_zone`, dan `max_cluster_radius_km`.
    - **Nearest Neighbor + 2-opt (Haversine)** per zona dari Hub Dapur untuk urutan `#01..#N` & estimasi total jarak (`estimated_distance_km`).
  - `DispatchService`:
    - `generateZonesAndRoutes()` → membuat `dispatch_zones` (`Z1..ZK`) dan mengupdate `deliveries` (`dispatch_zone_id`, `sequence_number`, `distance_from_prev_km`, `polar_angle_deg`), status batch → `zoned`.
    - `assignCourier()` → menugaskan kurir dapur yang aktif ke zona.
    - `reorderStops()` & `moveDeliveryToZone()` → override urutan/zona manual + set `is_manually_adjusted = true` + hitung ulang metrik zona.
    - `lockBatch()` → validasi seluruh zona sudah siap lalu kunci rute (`status = locked`, `locked_at`, `locked_by`).
    - Integrasi `GoogleMapsUrlService` pada resource zona untuk tombol **Preview Rute di Google Maps** (otomatis dipecah per <=10 titik).
- **Frontend (`Pages/Dispatch/`):**
  - `index.vue`, `api.ts`, `skeletons.vue`, `components/ZoneSummaryHeader.vue`, `ZoneRouteCard.vue` (urutan `#01..#N`, drag-and-drop, pindah zona, tombol Preview GMaps), `AssignCourierSheet.vue`.

### Definition of Done (DoD)
- [ ] Unit test `RoutingEngineService`: 100 titik selesai < 100 ms, tidak ada zona yang melebihi batas kotak/titik, tidak ada titik yang hilang/duplikat, dan 2-opt memperpendek/mempertahankan jarak rute.
- [ ] Preview Google Maps menghasilkan URL koordinat murni (`lat,lng`) tanpa teks alamat, otomatis terpecah jika >10 stops.
- [ ] Setelah batch berstatus `locked`, perubahan urutan/sinkronisasi draft ditolak kecuali dibuka kembali oleh Admin sebelum pengantaran dimulai.

---

## Fase 7 — Cetak Stiker Label (F-09, F-10), Mode Kurir (F-11) & Dashboard Monitoring

**Status:** `[ ] Belum Mulai`  
**Target:** Seluruh alur *Route-Synced Packing* hingga eksekusi pengantaran 1-per-1 oleh kurir dan pemantauan progres admin selesai end-to-end.

### Deliverables
- **7A — Cetak Stiker Label Sinkron Rute (F-09, F-10):**
  - Backend: `LabelPrintService` + `Web\LabelController` (hanya batch `locked` / `in_progress`, urut per zona & `#01..#N`).
  - Frontend: `Pages/Labels/` + `PrintLayout.vue` dengan preset `@media print`: **Thermal 58mm**, **Thermal 80mm**, **Stiker 50×30mm**, **Stiker 70×50mm**, dan **Grid A4**.
  - Informasi tercetak: `SIANG | Z1 | K-Budi #01`, Nama, Alamat Singkat, Patokan, Menu/Porsi, dan kotak peringatan **Alergi/Pantangan** cetak tebal.
- **7B — Mode Kurir Mobile-First (F-11):**
  - Backend: `CourierDeliveryService`, `CourierDeliveryController`, `DeliveryPolicy` (kurir hanya melihat zona tugasnya hari ini; klik **Selesai Antar** mengubah `deliveries.status = delivered`, `delivered_at`, `delivered_by`, memperbarui `dispatch_zones.delivered_stops` dan status zona/batch).
  - Frontend: `Pages/Courier/` (`index.vue`, `history.vue`, `api.ts`, `skeletons.vue`, `ActiveDeliveryCard.vue`, `StandbyNotice.vue`) di dalam `CourierLayout.vue`.
  - Fitur ketahanan sinyal: `useOfflineRouteCache.ts` menyimpan daftar rute hari ini di `localStorage` agar nama, patokan, dan tombol navigasi tetap terbaca saat sinyal lemah.
  - Aksi tiap kartu: **Navigasi Google Maps (1 Tujuan)**, **Chat WA Pelanggan (`wa.me` + template pesan)**, dan **Selesai Antar** (otomatis fokus ke titik berikutnya).
- **7C — Dashboard Monitoring Admin:**
  - `Pages/Dashboard/` (`index.vue`, `api.ts`, `skeletons.vue`): ringkasan porsi & kloter hari ini, progres bar per Time Slot & per Zona (misal *Kloter Siang — Z1 (K-Budi): 14/15 terkirim*), serta tombol cepat ke Kitchen Sheet & Dispatch.

### Definition of Done (DoD)
- [ ] Kurir tanpa penugasan hari ini melihat layar **Standby**.
- [ ] Pest test memverifikasi Kurir A tidak bisa mengakses atau menandai terkirim delivery milik Kurir B (dalam dapur sama maupun dapur berbeda → `403`/`404`).
- [ ] Saat titik terakhir di zona ditandai terkirim, status `dispatch_zones` otomatis menjadi `completed`, dan bila semua zona selesai, `dispatch_batches` otomatis menjadi `completed`.
- [ ] Preview cetak label teruji rapi di browser untuk format thermal & A4.

---

## Fase 8 — PWA Readiness, Audit Keamanan Multi-Tenant & QA Gate (MVP Release)

**Status:** `[ ] Belum Mulai`  
**Target:** Aplikasi siap dipakai operasional harian nyata oleh bisnis katering secara stabil, aman, dan nyaman di HP.

### Deliverables
- **PWA Dasar:** `manifest.webmanifest`, ikon aplikasi (menggunakan aset brand/logo saat tersedia), meta tags *Add to Home Screen* Android/iOS untuk Mode Kurir & Admin.
- **Audit Keamanan Multi-Tenant:** Peninjauan ulang seluruh `FormRequest`, `Controller`, `Policy`, `BelongsToKitchen`, dan `FileManagerService` agar nol celah *cross-kitchen*.
- **Full CI & QA Check:**
  - `composer run ci:check` (`npm run check`, `npm run types:check`, `pint --test`, `phpstan`, `php artisan test`).
  - Uji responsif mobile-first (360px, 390px, 768px, 1280px) dan alur end-to-end 3 role (Admin → Tim Dapur → Kurir).

---

## Pasca-MVP (Roadmap Lanjutan — PRD Bagian 8)

### Fase 9 — Bukti Kirim (PoD) & Retensi Pelanggan
- Upload foto **Proof of Delivery (PoD)** ber-timestamp & GPS oleh kurir (memanfaatkan `FileManagerService` private per `kitchen_id` + kolom `deliveries.proof_photo_path` yang sudah disiapkan sejak Fase 0).
- Notifikasi & pengingat otomatis **H-2** saat kuota paket langganan pelanggan hampir habis (*renewal alert*) beserta tombol kirim pesan WA cepat.

### Fase 10 — Keuangan, Menu Mingguan & Skala Besar (>300 Porsi/Hari)
- Generator tagihan/invoice PDF otomatis per periode langganan maupun order harian + pelacakan status bayar (*Lunas / Belum Bayar*).
- Kalender rotasi menu mingguan per dapur.
- Opsi integrasi *road-aware routing* (OSRM self-hosted) sebagai alternatif mesin routing bagi dapur skala besar.
