# Desain Database & Arsitektur Multi-Tenant: KaterRute

**Referensi PRD:** `knowledges/prd.md` (v1.4 — *Multi-Tenant Kitchen + Dual Model (Langganan & Order Harian) + Zero-Cost Routing & Auto-Zoning*)  
**Stack Target:** Laravel 13 (PHP 8.3+), Relasional DB (MySQL / PostgreSQL / SQLite dev)  
**Model Multi-Tenancy:** Single Database, Shared Schema — **Tenant Root: `kitchens` (`kitchen_id`)**

---

## 1. Prinsip Arsitektur Multi-Tenant & Dua Model Operasional Dapur

### 1.1 Isolasi Multi-Tenant per `kitchens` (Defense-in-Depth)

Seluruh data bisnis di KaterRute dipisahkan secara ketat berdasarkan **`kitchen_id`** (dapur/usaha katering). Satu dapur tidak boleh pernah bisa melihat, mengubah, atau mengaitkan data milik dapur lain (*zero cross-kitchen leakage*).

1. **Tenant Root pada `kitchens`:** Setiap bisnis katering/dapur memiliki 1 baris pada tabel `kitchens`.
2. **User Login Terikat ke Dapur (`users.kitchen_id`):**
   - Setiap akun pengguna (`owner`, `admin`, `kitchen_staff`, `courier`) **wajib memiliki `kitchen_id` (`NOT NULL`)** pada tabel `users`.
   - Saat user login menggunakan `email` + `password`, sistem langsung mengetahui dapur aktif dari `auth()->user()->kitchen_id` tanpa perlu input `kitchen_id` dari client.
   - `email` bersifat **unique secara global** agar proses login tetap satu pintu (tidak perlu memilih nama dapur saat login).
3. **Setiap Tabel Domain Wajib Memiliki `kitchen_id`:**
   - Semua tabel operasional maupun master (termasuk tabel pivot `customer_dietary_tag` dan `daily_order_dietary_tag`) menyimpan `kitchen_id` sebagai kolom `NOT NULL` yang berelasi ke `kitchens.id`.
   - Tujuannya agar query langsung dapat di-scope tanpa perlu *multi-hop join*, sekaligus mempermudah *composite indexing* dan audit keamanan.
4. **Composite Unique Constraints Berbasis `kitchen_id`:**
   - Kode atau nama unik bisnis selalu digabungkan dengan `kitchen_id`, misal:
     - `time_slots`: `UNIQUE (kitchen_id, code)` → Dapur A dan Dapur B sama-sama bisa punya kode `SIANG`.
     - `dietary_tags`: `UNIQUE (kitchen_id, name)` → Dapur A dan Dapur B sama-sama bisa punya tag `Tanpa Pedas`.
     - `dispatch_batches`: `UNIQUE (kitchen_id, dispatch_date, time_slot_id)`.
5. **Global Scope & Trait `BelongsToKitchen` (Level Aplikasi):**
   - Setiap Eloquent Model domain menggunakan trait `BelongsToKitchen` yang:
     - Memasang **Global Scope** `WHERE {table}.kitchen_id = auth()->user()->kitchen_id`.
     - Otomatis mengisi `kitchen_id` saat `creating` dari session user (mengabaikan input `kitchen_id` dari request).
     - Memblokir perubahan `kitchen_id` saat `updating`.
   - Semua validasi foreign key di Form Request **wajib** menyertakan filter `kitchen_id` (misal: `Rule::exists('customers', 'id')->where('kitchen_id', $kitchenId)`), sehingga mustahil mengaitkan `customer_id`, `time_slot_id`, atau `courier_id` milik dapur lain.
   - Route Model Binding otomatis melempar `404 Not Found` bila ID yang diakses berasal dari `kitchen_id` berbeda.
6. **Isolasi Khusus Role Kurir (`role = courier`):**
   - Selain terkunci pada `kitchen_id`, Policy/Scope untuk kurir membatasi akses **hanya** ke `dispatch_zones` dan `deliveries` yang ditugaskan kepadanya (`courier_id = auth()->id()`) pada tanggal aktif (`dispatch_date = today()`) untuk batch yang sudah dikunci (`locked` / `in_progress`).

### 1.2 Dukungan 2 Model Operasional Dapur (+ Hybrid)

Setiap `kitchen` dapat beroperasi dengan salah satu dari 3 mode (`kitchens.order_mode`):

| Mode (`order_mode`) | Pola Operasional | Sumber Data ke `deliveries` Harian |
| :--- | :--- | :--- |
| **`subscription`** | Pelanggan tetap setiap hari sama (paket 5/10/20 hari, jadwal rutin + fitur *skip*). | Otomatis digenerate dari `subscriptions` + `subscription_time_slots` (dikurangi `subscription_skips`). |
| **`daily_order`** | Daftar pengiriman berubah setiap hari berdasarkan PO / order harian yang masuk. | Diambil dari `daily_orders` (berstatus `confirmed`) pada tanggal & *time slot* terkait. |
| **`hybrid`** *(Default)* | Dapur memiliki pelanggan langganan tetap **sekaligus** menerima order harian / pesanan tambahan / trial 1 hari. | Menggabungkan keduanya ke dalam 1 `dispatch_batch` & mesin Auto-Zoning yang sama. |

> **Keunggulan Desain Unified `deliveries`:** Apapun model dapurnya (`subscription`, `daily_order`, maupun `hybrid`), seluruh proses hilir — **Kitchen Sheet (F-05)**, **Auto-Zoning & Optimasi Rute (F-06–F-08)**, **Cetak Stiker Label (F-09–F-10)**, dan **Mode Kurir (F-11)** — bekerja pada satu tabel seragam (`deliveries`) tanpa duplikasi logika!

---

## 2. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    kitchens ||--o{ users : "has"
    kitchens ||--o{ time_slots : "configures"
    kitchens ||--o{ dietary_tags : "defines"
    kitchens ||--o{ subscription_plans : "offers"
    kitchens ||--o{ customers : "owns"
    kitchens ||--o{ subscriptions : "manages"
    kitchens ||--o{ daily_orders : "receives"
    kitchens ||--o{ dispatch_batches : "runs"

    customers ||--o{ customer_dietary_tag : "has"
    dietary_tags ||--o{ customer_dietary_tag : "tagged_in"

    customers ||--o{ subscriptions : "subscribes"
    subscription_plans |o--o{ subscriptions : "template_for"
    subscriptions ||--o{ subscription_time_slots : "includes"
    time_slots ||--o{ subscription_time_slots : "selected_in"
    subscription_time_slots ||--o{ subscription_skips : "skipped_on"
    users |o--o{ subscription_skips : "recorded_by"

    customers ||--o{ daily_orders : "places"
    time_slots ||--o{ daily_orders : "ordered_for"
    users |o--o{ daily_orders : "created_by"
    daily_orders ||--o{ daily_order_dietary_tag : "has"
    dietary_tags ||--o{ daily_order_dietary_tag : "applied_to"

    time_slots ||--o{ dispatch_batches : "scheduled_for"
    users |o--o{ dispatch_batches : "locked_by"
    dispatch_batches ||--o{ dispatch_zones : "split_into"
    users |o--o{ dispatch_zones : "assigned_courier"

    dispatch_batches ||--o{ deliveries : "contains"
    dispatch_zones |o--o{ deliveries : "ordered_in"
    customers ||--o{ deliveries : "receives"
    subscriptions |o--o{ deliveries : "from_subscription"
    subscription_time_slots |o--o{ deliveries : "from_slot"
    daily_orders |o--o{ deliveries : "from_daily_order"
    time_slots ||--o{ deliveries : "delivered_in"
    users |o--o{ deliveries : "delivered_by"
```

---

## 3. Daftar Tabel & Spesifikasi Kolom

### Grup A — Tenant & Autentikasi

#### 1. `kitchens` (Tenant Root / Dapur Katering)
Menyimpan identitas usaha katering, model operasional dapur (`subscription` / `daily_order` / `hybrid`), koordinat Hub Dapur (Titik 0), parameter default Auto-Zoning, dan preferensi cetak label **(F-01, F-10)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID tenant dapur |
| `name` | `varchar(150)` | `NOT NULL` | Nama usaha katering / dapur |
| `slug` | `varchar(160)` | `UNIQUE`, `NOT NULL` | Identifier unik URL-safe |
| `order_mode` | `varchar(20)` | `DEFAULT 'hybrid'` | Enum: `subscription`, `daily_order`, `hybrid` |
| `phone` | `varchar(30)` | `NULL` | No. WhatsApp operasional dapur |
| `address` | `text` | `NULL` | Alamat lengkap dapur (Titik 0) |
| `latitude` | `decimal(10,7)` | `NULL` | Koordinat lintang dapur (Hub Titik 0) |
| `longitude` | `decimal(10,7)` | `NULL` | Koordinat bujur dapur (Hub Titik 0) |
| `timezone` | `varchar(50)` | `DEFAULT 'Asia/Jakarta'` | Zona waktu operasional (`Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`) |
| `cutoff_time` | `time` | `DEFAULT '20:00:00'` | Jam batas H-1 perubahan jadwal / skip / tutup PO |
| `default_max_boxes_per_zone` | `smallint unsigned` | `DEFAULT 20` | Parameter Auto-Zoning: maks. kotak per zona/kurir |
| `default_max_stops_per_zone` | `smallint unsigned` | `DEFAULT 15` | Parameter Auto-Zoning: maks. titik antar per zona/kurir |
| `default_max_cluster_radius_km` | `decimal(5,2)` | `DEFAULT 5.00` | Parameter Auto-Zoning: maks. jarak/radius klaster (km) |
| `default_label_format` | `varchar(30)` | `DEFAULT 'thermal_58'` | `thermal_58`, `thermal_80`, `sticker_50x30`, `sticker_70x50`, `a4_grid` |
| `is_active` | `boolean` | `DEFAULT true` | Status aktif tenant |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps Laravel |
| `deleted_at` | `timestamp` | `NULL` | Soft delete |

**Index:** `INDEX (is_active)`

---

#### 2. `users` (Akun Login — Owner, Admin, Tim Dapur & Kurir)
Memperluas tabel `users` bawaan Laravel agar setiap user langsung tertempel ke 1 dapur (`kitchen_id`) dan memiliki peran operasional **(F-01, F-11)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID user |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Dapur tempat user terdaftar (wajib!) |
| `name` | `varchar(255)` | `NOT NULL` | Nama lengkap user / kurir |
| `email` | `varchar(255)` | `UNIQUE`, `NOT NULL` | Email login (unik global) |
| `phone` | `varchar(30)` | `NULL` | No. HP / WhatsApp |
| `password` | `varchar(255)` | `NOT NULL` | Hash password |
| `role` | `varchar(30)` | `DEFAULT 'admin'` | Enum: `owner`, `admin`, `kitchen_staff`, `courier` |
| `courier_code` | `varchar(20)` | `NULL` | Kode singkat untuk stiker label jika `role = courier` (misal: `K-Budi`) |
| `max_boxes_override` | `smallint unsigned` | `NULL` | Override kapasitas kotak khusus kurir ini (opsional) |
| `max_stops_override` | `smallint unsigned` | `NULL` | Override kapasitas titik khusus kurir ini (opsional) |
| `is_active` | `boolean` | `DEFAULT true` | Nonaktifkan jika kurir/staf sedang cuti atau keluar |
| `email_verified_at` | `timestamp` | `NULL` | Verifikasi email |
| `remember_token` | `varchar(100)` | `NULL` | Token remember me |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps Laravel |

**Constraint & Index:**
- `UNIQUE (kitchen_id, courier_code)` *(nullable allowed)*
- `INDEX (kitchen_id, role, is_active)` — Cepat untuk daftar kurir aktif & manajemen tim dapur.

> **Catatan Desain Kurir:** Menyatukan kurir di tabel `users` (dengan `role = 'courier'`) menghindari duplikasi nama/telepon/akun login antara tabel `users` dan tabel `couriers` terpisah, serta memungkinkan Owner/Admin sesekali mengambil alih pengantaran zona jika darurat.

---

### Grup B — Master Konfigurasi Dapur

#### 3. `time_slots` (Kloter / Rentang Waktu Antar)
Konfigurasi rentang waktu pengiriman per dapur, misal *Pagi 06.30–08.30*, *Siang 10.30–12.30*, *Sore 16.00–18.00* **(F-01, F-09)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID time slot |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `code` | `varchar(20)` | `NOT NULL` | Kode singkat label, misal `PAGI`, `SIANG`, `SORE` |
| `name` | `varchar(60)` | `NOT NULL` | Nama tampilan, misal `Kloter Siang` |
| `start_time` | `time` | `NOT NULL` | Jam mulai rentang antar, misal `10:30:00` |
| `end_time` | `time` | `NOT NULL` | Jam selesai rentang antar, misal `12:30:00` |
| `sort_order` | `tinyint unsigned` | `DEFAULT 0` | Urutan tampil kloter dalam sehari |
| `is_active` | `boolean` | `DEFAULT true` | Status aktif kloter |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (kitchen_id, code)`
- `INDEX (kitchen_id, is_active, sort_order)`

---

#### 4. `dietary_tags` (Master Tag Alergi & Pantangan)
Standarisasi tag pantangan agar rekap **Kitchen Sheet (F-05)** dapat menghitung agregasi akurat (misal: *45 Standar, 3 Tanpa Pedas, 2 Tanpa Udang*) tanpa masalah typo pengetikan bebas.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID tag pantangan |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `name` | `varchar(60)` | `NOT NULL` | Nama tag, misal `Tanpa Pedas`, `No Seafood`, `Tanpa Udang` |
| `color` | `varchar(20)` | `DEFAULT 'red'` | Warna badge peringatan pada UI & label |
| `is_active` | `boolean` | `DEFAULT true` | Status aktif tag |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (kitchen_id, name)`
- `INDEX (kitchen_id, is_active)`

---

#### 5. `subscription_plans` (Template Paket Langganan — Model Langganan & Hybrid)
Template paket (5, 10, 20 hari) untuk mempercepat input langganan baru dan menyiapkan struktur harga untuk Fase 3 **(F-03)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID paket |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `name` | `varchar(100)` | `NOT NULL` | Misal `Paket Karyawan 10 Hari`, `Diet 20 Hari` |
| `total_days` | `smallint unsigned` | `NOT NULL` | Jumlah hari kirim paket (misal `5`, `10`, `20`) |
| `default_operating_days` | `json` | `NOT NULL` | Array ISO weekday `1..7` (`1`=Senin, `7`=Minggu), misal `[1,2,3,4,5]` |
| `default_portions` | `tinyint unsigned` | `DEFAULT 1` | Jumlah porsi default per slot |
| `price` | `bigint unsigned` | `DEFAULT 0` | Harga paket (Rupiah) — siap untuk Fase 3 |
| `is_active` | `boolean` | `DEFAULT true` | Status aktif paket |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Index:** `INDEX (kitchen_id, is_active)`

---

### Grup C — Pelanggan (Digunakan oleh Kedua Model)

#### 6. `customers` (Profil Pelanggan & Koordinat)
Menyimpan data kontak, alamat, patokan rumah, koordinat murni (`lat,lng`), dan pantangan default pelanggan **(F-02)**. Dipakai baik oleh pelanggan langganan tetap maupun pelanggan order harian (sehingga *repeat order* cukup pilih nama pelanggan tanpa input ulang alamat/koordinat).

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID pelanggan |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `name` | `varchar(150)` | `NOT NULL` | Nama pelanggan |
| `phone` | `varchar(30)` | `NOT NULL` | No. WA pelanggan (format dinormalisasi, misal `62812...`) untuk tautan `wa.me` |
| `address` | `text` | `NOT NULL` | Alamat lengkap teks |
| `short_address` | `varchar(150)` | `NULL` | Alamat singkat khusus untuk ruang sempit di stiker label thermal |
| `landmark` | `varchar(255)` | `NULL` | Patokan rumah/kantor (misal: `Pagar hitam sebelah apotek`) |
| `latitude` | `decimal(10,7)` | `NOT NULL` | Koordinat lintang hasil Leaflet/OSM atau parser Share Loc WA |
| `longitude` | `decimal(10,7)` | `NOT NULL` | Koordinat bujur hasil Leaflet/OSM atau parser Share Loc WA |
| `raw_maps_url` | `text` | `NULL` | URL mentah Share Location WA/Google Maps (untuk audit/re-parse) |
| `dietary_notes` | `varchar(255)` | `NULL` | Catatan pantangan default di luar master tag (misal: `Nasi setengah`) |
| `is_vip` | `boolean` | `DEFAULT false` | Penanda prioritas jika perlu override urutan rute |
| `is_active` | `boolean` | `DEFAULT true` | Status aktif pelanggan |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |
| `deleted_at` | `timestamp` | `NULL` | Soft delete |

**Index:**
- `INDEX (kitchen_id, is_active, name)`
- `INDEX (kitchen_id, phone)` *(non-unique agar 1 nomor WA dapat didaftarkan untuk 2 alamat berbeda, misal rumah & kantor)*

---

#### 7. `customer_dietary_tag` (Pivot Pantangan Permanen Pelanggan)
Menghubungkan pelanggan dengan satu atau lebih master tag alergi/pantangan permanen **(F-02, F-05)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Isolasi tenant pada tabel pivot |
| `customer_id` | `bigint unsigned` | `NOT NULL`, FK → `customers.id` (`CASCADE`) | ID pelanggan |
| `dietary_tag_id` | `bigint unsigned` | `NOT NULL`, FK → `dietary_tags.id` (`CASCADE`) | ID tag pantangan |

**Constraint & Index:**
- `PRIMARY KEY (customer_id, dietary_tag_id)`
- `INDEX (kitchen_id, dietary_tag_id)`

---

### Grup D1 — Sumber Pesanan 1: Langganan Tetap (`order_mode = subscription` / `hybrid`)

#### 8. `subscriptions` (Kontrak Langganan Pelanggan)
Menyimpan periode langganan, jumlah hari paket, dan hari operasional pelanggan tetap **(F-03, F-04)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID langganan |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `customer_id` | `bigint unsigned` | `NOT NULL`, FK → `customers.id` (`CASCADE`) | Pelanggan pemilik langganan |
| `subscription_plan_id` | `bigint unsigned` | `NULL`, FK → `subscription_plans.id` (`SET NULL`) | Referensi template paket (opsional) |
| `total_days` | `smallint unsigned` | `NOT NULL` | Total kuota hari kirim (misal `5`, `10`, `20`) |
| `operating_days` | `json` | `NOT NULL` | Hari operasional ISO weekday `1..7`, misal `[1,2,3,4,5]` (Sen–Jum) |
| `start_date` | `date` | `NOT NULL` | Tanggal mulai pengiriman |
| `end_date` | `date` | `NOT NULL` | Tanggal berakhir terjauh dari seluruh slot (otomatis diperpanjang saat ada *skip*) |
| `status` | `varchar(20)` | `DEFAULT 'active'` | Enum: `active`, `paused`, `completed`, `cancelled` |
| `notes` | `text` | `NULL` | Catatan khusus langganan |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Index:**
- `INDEX (kitchen_id, status, start_date, end_date)` — Query cepat mencari langganan aktif pada tanggal tertentu.
- `INDEX (kitchen_id, customer_id, status)`

---

#### 9. `subscription_time_slots` (Pilihan Time Slot & Porsi per Langganan)
Mendukung aturan **F-03** (*1 pelanggan bisa berlangganan lebih dari 1 time slot per hari dengan jumlah porsi berbeda per slot*) serta **F-04** (*skip pada time slot tertentu memperpanjang tanggal selesai slot tersebut secara presisi*).

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID slot langganan |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `subscription_id` | `bigint unsigned` | `NOT NULL`, FK → `subscriptions.id` (`CASCADE`) | Induk langganan |
| `time_slot_id` | `bigint unsigned` | `NOT NULL`, FK → `time_slots.id` (`RESTRICT`) | Time slot yang dipilih (Pagi/Siang/Sore) |
| `portions` | `tinyint unsigned` | `DEFAULT 1` | Jumlah porsi/kotak per pengiriman untuk slot ini |
| `total_days` | `smallint unsigned` | `NOT NULL` | Kuota hari kirim untuk slot ini (default menyalin `subscriptions.total_days`) |
| `start_date` | `date` | `NOT NULL` | Tanggal mulai slot ini |
| `end_date` | `date` | `NOT NULL` | Tanggal berakhir slot ini (otomatis bertambah setiap kali ada row di `subscription_skips`) |
| `is_active` | `boolean` | `DEFAULT true` | Status aktif slot |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (subscription_id, time_slot_id)`
- `INDEX (kitchen_id, time_slot_id, is_active, start_date, end_date)` — Query utama saat generate jadwal harian per Time Slot.

---

#### 10. `subscription_skips` (Jadwal Libur / Skip per Slot)
Mencatat tanggal dan time slot yang diliburkan oleh pelanggan **(F-04)**. Jika admin memilih **"Skip 1 Hari Penuh"**, aplikasi menyisipkan 1 baris untuk setiap `subscription_time_slot` aktif pada tanggal tersebut di dalam 1 transaksi DB, lalu otomatis menghitung ulang `subscription_time_slots.end_date` dan `subscriptions.end_date`.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID skip |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `subscription_id` | `bigint unsigned` | `NOT NULL`, FK → `subscriptions.id` (`CASCADE`) | Langganan terkait |
| `subscription_time_slot_id` | `bigint unsigned` | `NOT NULL`, FK → `subscription_time_slots.id` (`CASCADE`) | Slot spesifik yang di-skip |
| `customer_id` | `bigint unsigned` | `NOT NULL`, FK → `customers.id` (`CASCADE`) | Denormalisasi untuk filter cepat per pelanggan |
| `skip_date` | `date` | `NOT NULL` | Tanggal libur |
| `reason` | `varchar(255)` | `NULL` | Alasan skip (misal: `Ke luar kota`, `Puasa`) |
| `created_by` | `bigint unsigned` | `NULL`, FK → `users.id` (`SET NULL`) | Admin yang mencatat skip |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (subscription_time_slot_id, skip_date)` — Mencegah double-skip pada slot & tanggal yang sama.
- `INDEX (kitchen_id, skip_date)`
- `INDEX (kitchen_id, customer_id, skip_date)`

---

### Grup D2 — Sumber Pesanan 2: Order Harian / PO (`order_mode = daily_order` / `hybrid`)

#### 11. `daily_orders` (Pesanan Berbasis Order Harian / On-Demand)
Digunakan oleh dapur yang daftar pengirimannya berbeda-beda setiap hari berdasarkan order/PO harian, serta dapur *hybrid* yang menerima pesanan ekstra atau *trial* di luar paket langganan. Order bisa dicatat jauh hari (H-1, H-2, dst.) sebelum `dispatch_batch` hari-H dibentuk.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID order harian |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `customer_id` | `bigint unsigned` | `NOT NULL`, FK → `customers.id` (`RESTRICT`) | Pelanggan pemesan |
| `time_slot_id` | `bigint unsigned` | `NOT NULL`, FK → `time_slots.id` (`RESTRICT`) | Kloter antar yang dipilih |
| `order_date` | `date` | `NOT NULL` | Tanggal pengiriman yang dipesan |
| `order_number` | `varchar(30)` | `NULL` | Nomor referensi order internal per dapur (opsional, misal `ORD-20261216-001`) |
| `menu_name` | `varchar(120)` | `NULL` | Nama menu/paket khusus hari itu (misal `Paket Ayam Bakar`, `Bento Diet`) |
| `portions` | `smallint unsigned` | `DEFAULT 1` | Jumlah kotak makan pada order ini |
| `dietary_notes` | `varchar(255)` | `NULL` | Catatan modifikasi/pantangan khusus order ini (misal `Sambal dipisah`) |
| `address_override` | `text` | `NULL` | Alamat khusus jika berbeda dari alamat utama pelanggan (opsional) |
| `short_address_override` | `varchar(150)` | `NULL` | Alamat singkat khusus untuk stiker label (opsional) |
| `landmark_override` | `varchar(255)` | `NULL` | Patokan khusus jika dikirim ke alamat berbeda (opsional) |
| `latitude_override` | `decimal(10,7)` | `NULL` | Koordinat lintang khusus jika alamat berbeda (opsional) |
| `longitude_override` | `decimal(10,7)` | `NULL` | Koordinat bujur khusus jika alamat berbeda (opsional) |
| `total_price` | `bigint unsigned` | `DEFAULT 0` | Total nominal order dalam Rupiah (siap untuk Fase 3) |
| `status` | `varchar(20)` | `DEFAULT 'confirmed'` | Enum: `pending`, `confirmed`, `cancelled` |
| `notes` | `text` | `NULL` | Catatan internal admin |
| `created_by` | `bigint unsigned` | `NULL`, FK → `users.id` (`SET NULL`) | Admin yang menginput order |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (kitchen_id, order_number)` *(nullable allowed)*
- `INDEX (kitchen_id, order_date, time_slot_id, status)` — Query utama saat sinkronisasi harian ke Kitchen Sheet & `deliveries`!
- `INDEX (kitchen_id, customer_id, order_date)`

> **Catatan Override Alamat & Pantangan:** Jika `address_override` / `latitude_override` / `longitude_override` bernilai `NULL`, sistem otomatis memakai alamat & koordinat utama dari `customers`. Saat form tambah order dibuka untuk pelanggan tertentu, tag pantangan dari `customer_dietary_tag` otomatis di-*prefill* ke `daily_order_dietary_tag` dan bebas diubah admin khusus untuk order hari itu saja.

---

#### 12. `daily_order_dietary_tag` (Pivot Tag Pantangan Khusus per Order Harian)
Memungkinkan pelanggan yang memesan harian memiliki pantangan berbeda di tiap order (misal hari ini pesan *Tanpa Pedas*, besok pesan *Standar* untuk tamu kantor) sambil tetap terhitung akurat di **Kitchen Sheet (F-05)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Isolasi tenant pada tabel pivot |
| `daily_order_id` | `bigint unsigned` | `NOT NULL`, FK → `daily_orders.id` (`CASCADE`) | ID order harian |
| `dietary_tag_id` | `bigint unsigned` | `NOT NULL`, FK → `dietary_tags.id` (`CASCADE`) | ID tag pantangan |

**Constraint & Index:**
- `PRIMARY KEY (daily_order_id, dietary_tag_id)`
- `INDEX (kitchen_id, dietary_tag_id)`

---

### Grup E — Operasional Harian, Auto-Zoning, Rute & Pengiriman (Seragam untuk Semua Model)

#### 13. `dispatch_batches` (Sesi Operasional per Tanggal & Time Slot)
Mewakili 1 kloter harian dapur (contoh: *16 Des 2026 — Kloter SIANG*) dari tahap produksi dapur (*Kitchen Sheet*), *Auto-Zoning*, penguncian rute (*Lock Route*), hingga seluruh pengantaran selesai **(F-05, F-06, F-07)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID batch |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `time_slot_id` | `bigint unsigned` | `NOT NULL`, FK → `time_slots.id` (`RESTRICT`) | Time slot kloter ini |
| `dispatch_date` | `date` | `NOT NULL` | Tanggal pengiriman |
| `status` | `varchar(20)` | `DEFAULT 'draft'` | Enum: `draft`, `zoned`, `locked`, `in_progress`, `completed` |
| `hub_latitude` | `decimal(10,7)` | `NOT NULL` | Snapshot koordinat lat dapur saat batch dibuat |
| `hub_longitude` | `decimal(10,7)` | `NOT NULL` | Snapshot koordinat lng dapur saat batch dibuat |
| `max_boxes_per_zone` | `smallint unsigned` | `NOT NULL` | Snapshot kapasitas kotak/zona yang dipakai |
| `max_stops_per_zone` | `smallint unsigned` | `NOT NULL` | Snapshot kapasitas titik/zona yang dipakai |
| `max_cluster_radius_km` | `decimal(5,2)` | `NOT NULL` | Snapshot radius klaster (km) yang dipakai |
| `total_zones` | `smallint unsigned` | `DEFAULT 0` | Jumlah zona yang terbentuk otomatis |
| `total_stops` | `smallint unsigned` | `DEFAULT 0` | Total titik pengantaran aktif |
| `total_boxes` | `smallint unsigned` | `DEFAULT 0` | Total kotak makan yang harus dimasak & dikirim |
| `generated_at` | `timestamp` | `NULL` | Waktu terakhir Auto-Zoning dijalankan |
| `locked_at` | `timestamp` | `NULL` | Waktu rute dikunci (*Lock Route*) |
| `locked_by` | `bigint unsigned` | `NULL`, FK → `users.id` (`SET NULL`) | Admin yang mengunci rute |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (kitchen_id, dispatch_date, time_slot_id)` — Tepat 1 batch per dapur, tanggal, dan kloter.
- `INDEX (kitchen_id, dispatch_date, status)`

---

#### 14. `dispatch_zones` (Zona Otomatis & Penugasan Kurir)
Mewakili setiap zona hasil **Sweep Algorithm + Haversine Capacitated Clustering** di dalam sebuah `dispatch_batch` (misal `Z1`, `Z2`, `Z3`), lengkap dengan penugasan kurir dan progres pengiriman **(F-06, F-07, F-08, F-11)**.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID zona |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `dispatch_batch_id` | `bigint unsigned` | `NOT NULL`, FK → `dispatch_batches.id` (`CASCADE`) | Induk batch harian |
| `courier_id` | `bigint unsigned` | `NULL`, FK → `users.id` (`SET NULL`) | Kurir yang ditugaskan (`users.role = 'courier'`, `kitchen_id` sama) |
| `zone_number` | `smallint unsigned` | `NOT NULL` | Nomor urut zona (`1`, `2`, `3`, ...) |
| `zone_code` | `varchar(10)` | `NOT NULL` | Kode zona untuk stiker label (misal `Z1`, `Z2`) |
| `total_stops` | `smallint unsigned` | `DEFAULT 0` | Total titik pelanggan di zona ini |
| `total_boxes` | `smallint unsigned` | `DEFAULT 0` | Total kotak makan di zona ini |
| `delivered_stops` | `smallint unsigned` | `DEFAULT 0` | Jumlah titik yang sudah berstatus `delivered` |
| `estimated_distance_km` | `decimal(7,2)` | `NULL` | Estimasi total jarak Haversine rute zona (km) |
| `is_manually_adjusted` | `boolean` | `DEFAULT false` | `true` jika admin melakukan drag-and-drop / pindah titik manual |
| `status` | `varchar(20)` | `DEFAULT 'pending'` | Enum: `pending`, `assigned`, `in_progress`, `completed` |
| `started_at` | `timestamp` | `NULL` | Waktu kurir memulai pengiriman zona ini |
| `completed_at` | `timestamp` | `NULL` | Waktu seluruh titik di zona ini selesai |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (dispatch_batch_id, zone_number)`
- `INDEX (kitchen_id, courier_id, status)` — Query utama Mode Kurir saat mengecek penugasan aktif hari ini.
- `INDEX (kitchen_id, dispatch_batch_id)`

---

#### 15. `deliveries` (Item Pengiriman Harian & Urutan Rute — Unified)
Tabel operasional inti untuk setiap titik antar pelanggan pada tanggal & kloter tertentu, baik yang berasal dari **Langganan Tetap (`source_type = 'subscription'`)** maupun **Order Harian (`source_type = 'daily_order'`)** **(F-05, F-06, F-07, F-09, F-11)**. Menyimpan **snapshot** profil pelanggan, menu, koordinat, dan pantangan agar histori pengiriman serta stiker label tetap akurat walau profil pelanggan diubah di kemudian hari.

| Kolom | Tipe Data | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | PK, Auto Increment | ID pengiriman |
| `kitchen_id` | `bigint unsigned` | `NOT NULL`, FK → `kitchens.id` (`CASCADE`) | Pemilik dapur |
| `dispatch_batch_id` | `bigint unsigned` | `NOT NULL`, FK → `dispatch_batches.id` (`CASCADE`) | Batch kloter harian |
| `dispatch_zone_id` | `bigint unsigned` | `NULL`, FK → `dispatch_zones.id` (`SET NULL`) | Zona hasil Auto-Zoning (`NULL` sebelum digenerate) |
| `customer_id` | `bigint unsigned` | `NOT NULL`, FK → `customers.id` (`RESTRICT`) | Referensi pelanggan |
| `source_type` | `varchar(20)` | `NOT NULL` | Enum: `subscription` atau `daily_order` |
| `subscription_id` | `bigint unsigned` | `NULL`, FK → `subscriptions.id` (`SET NULL`) | Terisi jika `source_type = subscription` |
| `subscription_time_slot_id` | `bigint unsigned` | `NULL`, FK → `subscription_time_slots.id` (`SET NULL`) | Sumber slot langganan (jika `source_type = subscription`) |
| `daily_order_id` | `bigint unsigned` | `NULL`, FK → `daily_orders.id` (`SET NULL`) | Sumber order harian (jika `source_type = daily_order`) |
| `time_slot_id` | `bigint unsigned` | `NOT NULL`, FK → `time_slots.id` (`RESTRICT`) | Denormalisasi kloter waktu |
| `delivery_date` | `date` | `NOT NULL` | Denormalisasi tanggal pengiriman |
| `sequence_number` | `smallint unsigned` | `NULL` | Nomor urut final dalam zona (`1` s/d `N`, tercetak sebagai `#01`..`#N`) |
| `polar_angle_deg` | `decimal(6,2)` | `NULL` | Sudut polar (0–360°) dari titik Dapur (untuk Sweep Algorithm) |
| `distance_from_prev_km` | `decimal(6,2)` | `NULL` | Jarak Haversine dari titik sebelumnya (atau dari Dapur untuk `#01`) |
| `menu_name_snapshot` | `varchar(120)` | `NULL` | Snapshot nama menu (terisi dari `daily_orders.menu_name` atau `NULL` untuk menu harian seragam) |
| `portions` | `smallint unsigned` | `DEFAULT 1` | Jumlah kotak makan pada pengiriman ini |
| `is_standard_menu` | `boolean` | `DEFAULT true` | `true` jika tanpa tag pantangan & tanpa `dietary_notes` (untuk Kitchen Sheet) |
| `dietary_tags_snapshot` | `json` | `NULL` | Snapshot array nama pantangan, misal `["Tanpa Pedas", "Tanpa Udang"]` |
| `dietary_notes_snapshot` | `varchar(255)` | `NULL` | Snapshot catatan pantangan bebas |
| `customer_name_snapshot` | `varchar(150)` | `NOT NULL` | Snapshot nama pelanggan untuk label & kurir |
| `customer_phone_snapshot` | `varchar(30)` | `NOT NULL` | Snapshot No. WA untuk tombol `wa.me` kurir |
| `address_snapshot` | `text` | `NOT NULL` | Snapshot alamat lengkap (hasil resolusi override vs alamat utama) |
| `short_address_snapshot` | `varchar(150)` | `NULL` | Snapshot alamat singkat untuk label thermal |
| `landmark_snapshot` | `varchar(255)` | `NULL` | Snapshot patokan rumah |
| `latitude` | `decimal(10,7)` | `NOT NULL` | Snapshot lintang untuk routing & Google Maps URL |
| `longitude` | `decimal(10,7)` | `NOT NULL` | Snapshot bujur untuk routing & Google Maps URL |
| `status` | `varchar(20)` | `DEFAULT 'scheduled'` | Enum: `scheduled`, `packed`, `out_for_delivery`, `delivered`, `failed`, `cancelled` |
| `delivered_at` | `timestamp` | `NULL` | Timestamp saat kurir menekan "Selesai Antar" |
| `delivered_by` | `bigint unsigned` | `NULL`, FK → `users.id` (`SET NULL`) | User kurir yang menyelesaikan pengantaran |
| `delivery_notes` | `varchar(255)` | `NULL` | Catatan kurir saat serah terima (misal `Titip satpam`) |
| `proof_photo_path` | `varchar(255)` | `NULL` | Path foto bukti kirim — disiapkan untuk Fase 2 (PoD) |
| `created_at`, `updated_at` | `timestamp` | `NULL` | Timestamps |

**Constraint & Index:**
- `UNIQUE (dispatch_batch_id, subscription_time_slot_id)` — Mencegah duplikasi generate dari slot langganan yang sama pada batch yang sama *(multiple `NULL` diizinkan)*.
- `UNIQUE (dispatch_batch_id, daily_order_id)` — Mencegah duplikasi generate dari order harian yang sama pada batch yang sama *(multiple `NULL` diizinkan)*.
- `INDEX (kitchen_id, delivery_date, time_slot_id)` — Query Kitchen Sheet & monitoring harian.
- `INDEX (dispatch_zone_id, sequence_number)` — Query cetak stiker label (diurutkan `#01..#N`) & daftar kartu Mode Kurir.
- `INDEX (kitchen_id, source_type, delivery_date)` — Memudahkan filter/analitik perbandingan volume langganan vs order harian.
- `INDEX (kitchen_id, status, delivery_date)`

---

### Grup F — Tabel Infrastruktur Bawaan Laravel (Global / Non-Tenant)

Tabel bawaan Laravel tetap dipertahankan tanpa `kitchen_id`:
- `password_reset_tokens`
- `sessions` *(menyimpan sesi login user yang terikat ke `user_id` → `users.kitchen_id`)*
- `cache`, `cache_locks`
- `jobs`, `job_batches`, `failed_jobs`

---

## 4. Daftar Enum PHP yang Disarankan

Seluruh kolom `status`, `role`, `order_mode`, `source_type`, dan `format` sebaiknya dimodelkan dengan PHP Backed Enum (`string`) dan di-cast di Model:

| Enum Class | Nilai (`value`) | Penggunaan |
| :--- | :--- | :--- |
| `App\Enums\KitchenOrderMode` | `Subscription = 'subscription'`, `DailyOrder = 'daily_order'`, `Hybrid = 'hybrid'` | `kitchens.order_mode` |
| `App\Enums\UserRole` | `Owner = 'owner'`, `Admin = 'admin'`, `KitchenStaff = 'kitchen_staff'`, `Courier = 'courier'` | `users.role` |
| `App\Enums\LabelFormat` | `Thermal58 = 'thermal_58'`, `Thermal80 = 'thermal_80'`, `Sticker50x30 = 'sticker_50x30'`, `Sticker70x50 = 'sticker_70x50'`, `A4Grid = 'a4_grid'` | `kitchens.default_label_format` |
| `App\Enums\SubscriptionStatus` | `Active = 'active'`, `Paused = 'paused'`, `Completed = 'completed'`, `Cancelled = 'cancelled'` | `subscriptions.status` |
| `App\Enums\DailyOrderStatus` | `Pending = 'pending'`, `Confirmed = 'confirmed'`, `Cancelled = 'cancelled'` | `daily_orders.status` |
| `App\Enums\DeliverySourceType` | `Subscription = 'subscription'`, `DailyOrder = 'daily_order'` | `deliveries.source_type` |
| `App\Enums\DispatchBatchStatus` | `Draft = 'draft'`, `Zoned = 'zoned'`, `Locked = 'locked'`, `InProgress = 'in_progress'`, `Completed = 'completed'` | `dispatch_batches.status` |
| `App\Enums\DispatchZoneStatus` | `Pending = 'pending'`, `Assigned = 'assigned'`, `InProgress = 'in_progress'`, `Completed = 'completed'` | `dispatch_zones.status` |
| `App\Enums\DeliveryStatus` | `Scheduled = 'scheduled'`, `Packed = 'packed'`, `OutForDelivery = 'out_for_delivery'`, `Delivered = 'delivered'`, `Failed = 'failed'`, `Cancelled = 'cancelled'` | `deliveries.status` |

---

## 5. Alur Siklus Data Harian (Mapping ke PRD & 2 Model Dapur)

1. **Sinkronisasi Daftar Kirim Harian & Kitchen Sheet (F-05):**
   - Ketika Admin / Tim Dapur membuka tanggal `D` dan Time Slot `T` (pada `kitchen_id = K`):
     - Sistem mencari atau membuat `dispatch_batches` untuk `(K, D, T)` dengan status `draft`.
     - Selama batch masih `draft`, sistem menyinkronkan pengiriman dari sumber sesuai `kitchens.order_mode`:
       - **Jika `subscription` atau `hybrid`:** Ambil seluruh `subscription_time_slots` aktif di dapur `K` (`subscriptions.status = 'active'`, `D BETWEEN start_date AND end_date`, ISO weekday `D` ada di `operating_days`, tidak ada di `subscription_skips`) → upsert ke `deliveries` dengan `source_type = 'subscription'`.
       - **Jika `daily_order` atau `hybrid`:** Ambil seluruh `daily_orders` di dapur `K` dengan `order_date = D`, `time_slot_id = T`, dan `status = 'confirmed'` → upsert ke `deliveries` dengan `source_type = 'daily_order'` (menggunakan alamat/koordinat override jika ada, serta `daily_order_dietary_tag` & `menu_name`).
     - Jika ada `subscription_skips` baru atau `daily_orders` diubah ke `cancelled` saat batch masih `draft`, baris `deliveries` terkait otomatis dihapus/dibatalkan.
   - **Kitchen Sheet** cukup mengagregasi tabel `deliveries` pada `dispatch_batch_id` tersebut:
     - Dikelompokkan per `menu_name_snapshot` (bila kosong, tampil sebagai *Menu Harian*), lalu dipecah `SUM(portions) WHERE is_standard_menu = true` vs rincian `dietary_tags_snapshot` + `dietary_notes_snapshot`.

2. **Perhitungan Auto-Extend saat Skip (F-04 — Khusus Langganan):**
   - Admin menambahkan/menghapus baris di `subscription_skips` pada `subscription_time_slot_id` tertentu.
   - Service menghitung ulang `subscription_time_slots.end_date` dengan menghitung maju mulai `start_date` sebanyak `total_days` hari operasional yang tidak berada di `subscription_skips`.
   - `subscriptions.end_date` diperbarui ke `MAX(subscription_time_slots.end_date)`.

3. **Auto-Zoning & Optimasi Rute (F-06, F-07, F-08):**
   - Admin klik **"Generate Zona & Rute"** pada `dispatch_batch`:
     - Algoritma **Sweep (Polar Angle) + Haversine Capacitated Clustering** mengelompokkan seluruh `deliveries` aktif (baik dari langganan maupun order harian) berdasarkan `max_boxes_per_zone`, `max_stops_per_zone`, dan `max_cluster_radius_km`.
     - Sistem membuat baris `dispatch_zones` (`Z1..ZK`), lalu di tiap zona menjalankan **Nearest Neighbor + 2-opt (Haversine)** dari `(hub_latitude, hub_longitude)` untuk mengisi `deliveries.dispatch_zone_id`, `sequence_number`, dan `distance_from_prev_km`.
     - Status `dispatch_batches` berubah menjadi `zoned`.
   - Admin memilih `dispatch_zones.courier_id`, dapat melakukan drag-and-drop urutan (`sequence_number`) atau pindah titik antar-zona (`dispatch_zone_id`), lalu melihat **Preview Rute Google Maps** yang di-generate dinamis dari koordinat `deliveries` terurut (dipecah per 9–10 titik bila > 10 stops).
   - Admin klik **"Kunci Rute"** → `dispatch_batches.status = 'locked'`, `locked_at = now()`, `locked_by = auth()->id()`.

4. **Cetak Label & Eksekusi Mode Kurir (F-09, F-10, F-11):**
   - **Cetak Label:** Query `deliveries` di dalam `dispatch_batch` yang sudah `locked`, diurutkan per `dispatch_zones.zone_number ASC, deliveries.sequence_number ASC`. Format kode label: `{time_slot.code} | {zone.zone_code} | {courier.courier_code} #{sequence_number}` (contoh: `SIANG | Z1 | K-Budi #01`), lengkap dengan nama menu (jika ada), jumlah kotak, patokan, dan peringatan pantangan.
   - **Mode Kurir:** Kurir login → query `dispatch_zones` dengan `kitchen_id = auth()->user()->kitchen_id` dan `courier_id = auth()->id()` pada batch hari ini yang `locked` / `in_progress`.
     - Tidak ada zona → tampilan **Standby**.
     - Ada zona → tampilkan daftar `deliveries` urut `#01..#N` beserta link `https://www.google.com/maps/dir/?api=1&destination={lat},{lng}` dan `https://wa.me/{customer_phone_snapshot}`.
     - Saat tombol **"Selesai Antar"** ditekan → update `deliveries.status = 'delivered'`, `delivered_at = now()`, `delivered_by = auth()->id()`, dan perbarui counter `dispatch_zones.delivered_stops` serta status zona/batch bila seluruh titik selesai.

---

## 6. Urutan Migrasi Laravel yang Disarankan

Agar semua *foreign key constraints* berjalan mulus saat `php artisan migrate`:

1. `create_kitchens_table`
2. `add_kitchen_and_role_columns_to_users_table` *(menambah `kitchen_id`, `phone`, `role`, `courier_code`, `max_boxes_override`, `max_stops_override`, `is_active` ke `users`)*
3. `create_time_slots_table`
4. `create_dietary_tags_table`
5. `create_subscription_plans_table`
6. `create_customers_table`
7. `create_customer_dietary_tag_table`
8. `create_subscriptions_table`
9. `create_subscription_time_slots_table`
10. `create_subscription_skips_table`
11. `create_daily_orders_table`
12. `create_daily_order_dietary_tag_table`
13. `create_dispatch_batches_table`
14. `create_dispatch_zones_table`
15. `create_deliveries_table`
