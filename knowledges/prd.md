# Product Requirements Document (PRD): Sistem Manajemen Pesanan, Langganan & Optimasi Rute Katering Harian

**Nama Proyek (Working Title):** KaterRute  
**Versi:** 1.4 (MVP — *Multi-Tenant Kitchen + Dual Model (Langganan & Order Harian) + Zero-Cost Routing & Auto-Zoning*)  
**Target Pasar:** Usaha Katering Harian (Langganan Tetap, PO/Order Harian, maupun Hybrid), Katering Diet/Sehat, dan Katering Rumahan/Kantor skala Menengah (20–300 porsi/hari).

---

## 1. Latar Belakang & Tujuan Produk

Pengusaha katering harian skala menengah umumnya mengelola pesanan menggunakan kombinasi WhatsApp dan spreadsheet manual. Pola ini memicu tiga masalah operasional utama setiap hari:
* **Human error di dapur:** Admin lupa mencatat jadwal libur (*skip*) atau pantangan/alergi pelanggan, sehingga makanan tetap dimasak atau salah kirim.
* **Proses *packing* lambat:** Penulisan nama dan alamat di kotak makan dilakukan manual atau dicetak acak, membuat pemilahan per kloter waktu dan per kurir memakan waktu.
* **Pengiriman & *dispatch* tidak efisien:** Kurir berangkat bersamaan tanpa perhitungan beban wilayah yang jelas, dan menentukan urutan antar berdasarkan ingatan sehingga rute berputar-putar, boros BBM, dan makanan tiba melewati jam makan.

Produk ini menggabungkan **Manajemen Langganan Tetap & Order Harian (PO)** dengan **Auto-Zoning & Optimasi Rute Pengiriman (Terdekat ke Terjauh)** berbasis **Time Slot (Rentang Waktu)** dalam satu alur kerja *multi-tenant* (terisolasi ketat per dapur/`kitchen`) yang hemat biaya operasional. Setiap dapur dapat memilih model operasionalnya — **Langganan Tetap** (pelanggan rutin setiap hari sama), **Order Harian** (daftar kirim berubah setiap hari sesuai pesanan/PO), atau **Hybrid** (keduanya sekaligus). Sistem secara otomatis mengelompokkan koordinat pesanan aktif menggunakan kalkulasi Haversine untuk menentukan **jumlah zona (kebutuhan kurir) paling efisien** di setiap kloter. Nilai tambah utamanya adalah **Route-Synced Packing**: kode kloter, zona otomatis, dan nomor urut rute langsung tercetak di stiker label kotak makan agar tim dapur dapat menumpuk kotak dari rute terjauh di dasar tas hingga rute terdekat di paling atas.

---

## 2. Target Pengguna (User Personas)

| Peran | Tanggung Jawab Harian | Kebutuhan Utama |
| :--- | :--- | :--- |
| **Admin / Pemilik Katering** | Mengatur profil dapur & model operasional (*Langganan*, *Order Harian*, atau *Hybrid*), *time slot* & kapasitas kurir, mencatat pelanggan baru, mengelola paket langganan/*skip* dan/atau menginput order harian (PO), menugaskan kurir ke zona yang terbentuk otomatis, memverifikasi preview rute, dan memantau progres pengiriman. | Rekap harian otomatis per kloter waktu (baik dari langganan maupun order harian), rekomendasi jumlah kurir/zona otomatis (*smart dispatch*), preview peta rute yang cepat, isolasi data aman per dapur, dan visibilitas status pengantaran. |
| **Tim Dapur & Packing** | Memasak per kloter waktu sesuai jumlah porsi & pantangan, menempel label, serta menyusun kotak makan ke tas kurir sesuai zona otomatis. | Daftar total porsi per *time slot* dan detail pantangan yang jelas; stiker label cepat cetak dengan kode slot waktu, zona, kurir, dan nomor urut rute. |
| **Kurir Internal** | Mengantar puluhan kotak makan di zona tugasnya dalam rentang waktu (*time slot*) yang ditentukan. | Daftar antar yang sudah terurut rapi (terdekat ke terjauh) khusus di zonanya, detail patokan rumah yang jelas, dan navigasi Google Maps **satu per satu** per pelanggan agar tidak salah serah. |

---

## 3. Ruang Lingkup MVP (Scope)

### Masuk dalam MVP (In-Scope)
* Arsitektur **Multi-Tenant per Dapur (`kitchens`)**: setiap akun user (Owner/Admin, Tim Dapur, dan Kurir) tertempel langsung pada 1 dapur saat login, dan seluruh data operasional terisolasi ketat per dapur tanpa risiko lintas dapur (*cross-kitchen*).
* Pengaturan **Model Operasional Dapur** (*Langganan Tetap*, *Order Harian / PO*, atau *Hybrid*), **Time Slot (Rentang Waktu Antar)** yang fleksibel dikonfigurasi bisnis (misal: *Pagi 06.30–08.30*, *Siang 10.30–12.30*, *Sore 16.00–18.00*), serta **Parameter Kapasitas Kurir** (maksimal kotak/titik per kurir & batas radius klaster).
* Manajemen database pelanggan (berserta koordinat `lat,lng` & catatan pantangan default) yang mendukung **2 sumber pesanan**:
  * **Langganan Tetap:** paket langganan, pilihan *time slot*, hari operasional, dan fitur *skip* hari/slot dengan auto-extend.
  * **Order Harian (PO / On-Demand):** input pesanan per tanggal & *time slot*, opsi nama menu harian, jumlah porsi, pantangan khusus per order, serta *override* alamat/koordinat sementara.
* Rekap otomatis jumlah masakan harian (*Kitchen Sheet*) yang dikelompokkan per **Time Slot** (gabungan pesanan langganan aktif & order harian terkonfirmasi, termasuk rincian menu & pantangan).
* **Auto-Zoning (Klasterisasi Dinamis) & Efisiensi Dispatch:** Sistem otomatis menghitung dan membentuk total zona yang dibutuhkan per *Time Slot* menggunakan jarak **Haversine** sehingga hanya jumlah kurir yang dibutuhkan saja yang diberangkatkan.
* Optimasi urutan rute otomatis menggunakan **Haversine (Nearest Neighbor + 2-opt)** di dalam tiap zona otomatis, dilengkapi penyesuaian manual (*drag-and-drop* antar-titik maupun pindah zona).
* **Preview Rute Keseluruhan** menggunakan *Google Maps Stop URL* berbasis koordinat yang sudah diurutkan.
* Cetak stiker label kotak makan otomatis yang memuat kode *time slot*, zona otomatis, kurir, nomor urut rute, info menu (jika ada), dan peringatan pantangan.
* Tampilan *mobile web* ringan khusus kurir untuk melihat daftar antar berurutan per *time slot*, menavigasi **1 per 1 per pelanggan** via Google Maps, menghubungi pelanggan via WA, dan menandai status "Terkirim".

### Di Luar MVP (Out-of-Scope untuk v1.0)
* Penjadwalan jam antar spesifik per individu pelanggan (misal: "harus sampai jam 11:15 tepat") yang membutuhkan algoritma *VRPTW* kompleks — digantikan dengan *grouping* rentang waktu (*Time Slot*).
* Pengaturan poligon peta manual untuk zona statis (digantikan oleh *Auto-Zoning* berbasis koordinat Haversine).
* Penggunaan API rute berbayar (Google Distance Matrix / Routes API) atau server *routing* pihak ketiga (OSRM).
* Eksekusi navigasi *multi-stop* sekali jalan secara langsung oleh kurir di lapangan (digantikan navigasi 1-per-1 agar nama, patokan, dan status antar tetap terkontrol).
* Aplikasi khusus pelanggan akhir (*end-customer app*), *payment gateway* otomatis, akuntansi/HPP bahan baku lengkap, *live GPS tracking* untuk pelanggan, dan WhatsApp API berbayar.

---

## 4. Spesifikasi Fitur Utama (Functional Requirements)

| Modul | ID | Nama Fitur | Deskripsi & Aturan Bisnis | Prioritas |
| :--- | :--- | :--- | :--- | :--- |
| **A. Master Konfigurasi** | F-01 | Pengaturan Dapur, Model Operasional, *Time Slot*, Hub & Kapasitas Kurir | Admin mengatur profil dapur (*tenant*), memilih **Model Operasional Dapur** (*Langganan Tetap*, *Order Harian*, atau *Hybrid*), titik koordinat Dapur (Titik 0), daftar **Time Slot** berbasis rentang waktu (misal: *Pagi: 06.30–08.30*, *Siang: 10.30–12.30*, *Sore: 16.00–18.00*), akun staf dapur & kurir yang terikat ke dapur tersebut, serta **Parameter Auto-Zoning** (misal: *Maks. 20 kotak atau 15 titik per zona/kurir*, dan *Maks. jarak antar-titik dalam 1 zona*). | P0 |
| **B. Pelanggan & Pesanan** | F-02 | Profil Pelanggan & Koordinat | Input Nama, No. WA, Alamat teks, alamat singkat, patokan rumah, tag alergi/pantangan default (misal: *No Seafood, Tidak Pedas*), dan **Koordinat Lokasi (`lat,lng`)** melalui *map picker* gratis (OpenStreetMap) atau fitur *paste* link *Share Location* WhatsApp yang otomatis mengekstrak koordinat. *(Digunakan baik oleh pelanggan langganan maupun pelanggan repeat order harian; Admin tidak perlu menginput zona secara manual).* | P0 |
| **B. Pelanggan & Pesanan** | F-03 | Paket & Jadwal Langganan *(Model Langganan & Hybrid)* | Atur paket pelanggan tetap (misal: 5, 10, atau 20 hari), pilihan **Time Slot** (Pagi / Siang / Sore, bisa lebih dari 1 slot per hari), hari operasional (Senin–Jumat / Senin–Sabtu), dan jumlah porsi per slot. Sistem otomatis memunculkan daftar pengiriman harian setiap hari operasional. | P0 |
| **B. Pelanggan & Pesanan** | F-03B | Input & Manajemen Order Harian / PO *(Model Order Harian & Hybrid)* | Admin dapat menginput pesanan berbasis order per **Tanggal & Time Slot** (baik untuk hari ini maupun H+1/H+N), memilih pelanggan existing atau tambah cepat pelanggan baru, mengisi jumlah porsi, opsional nama menu harian (misal *Paket Ayam Bakar*), pantangan khusus untuk order tersebut, status order (*Pending / Confirmed / Cancelled*), serta opsional *override* alamat/koordinat sementara jika dikirim ke lokasi berbeda. | P0 |
| **B. Pelanggan & Pesanan** | F-04 | Fitur *Skip* / Libur Hari *(Model Langganan & Hybrid)* | Admin dapat menandai tanggal (dan/atau *time slot*) tertentu sebagai *Skip* pada pelanggan langganan tertentu; sistem otomatis memperpanjang tanggal berakhirnya paket sebanyak jumlah hari/slot yang di-*skip*. | P0 |
| **B. Pelanggan & Pesanan** | F-05 | Daftar Produksi Dapur (*Kitchen Sheet*) | Rekap harian otomatis yang difilter per **Time Slot** (Pagi / Siang / Sore) dari gabungan seluruh pesanan aktif (Langganan Tetap + Order Harian terkonfirmasi), berisi total porsi kloter tersebut yang dikelompokkan berdasarkan nama menu (jika ada) serta menu standar vs menu modifikasi/pantangan (misal: *Kloter Siang: 45 Standar, 3 Tanpa Pedas, 2 Tanpa Udang*). | P0 |
| **C. Auto-Zoning & Optimasi Rute** | F-06 | Auto-Zoning & Smart Dispatch (Haversine) | Saat Admin memilih *Time Slot* dan klik **"Generate Zona & Rute"**, sistem mengelompokkan seluruh koordinat pesanan aktif secara otomatis berdasarkan kedekatan geografis (**Haversine Clustering / Sweep Algorithm**) dengan mempertimbangkan batas kapasitas kurir. Sistem menampilkan **Total Zona yang Terbentuk** (misal: *Terbentuk 2 Zona dari 28 pesanan → Cukup 2 Kurir*). Admin tinggal memilih nama kurir untuk masing-masing zona, dan tetap bisa memindahkan titik antar-zona secara manual jika perlu. | P0 |
| **C. Auto-Zoning & Optimasi Rute** | F-07 | Urutkan Rute per Zona (Haversine) | Di dalam setiap Zona yang terbentuk, sistem mengurutkan titik pengiriman menggunakan rumus **Haversine** dengan algoritma **Nearest Neighbor + 2-opt** mulai dari koordinat Dapur (Titik 0) agar jalur mengalir efisien dan tidak bolak-balik/menyilang. Admin tetap dapat melakukan **drag-and-drop manual (*override*)** untuk mengantisipasi penghalang fisik (kali, rel, jalan satu arah) atau prioritas VIP, lalu mengunci rute (*Lock Route*). | P0 |
| **C. Auto-Zoning & Optimasi Rute** | F-08 | Preview Rute via Google Maps Stop URL | Setelah zona dan urutan terbentuk, Admin dapat mengklik tombol **Preview Rute di Google Maps** pada tiap zona. Sistem men-generate tautan berantai berbasis koordinat: `https://www.google.com/maps/dir/{lat0},{lng0}/{lat1},{lng1}/...` sesuai urutan Haversine. Jika jumlah titik > 10, sistem otomatis memecah tombol preview per kloter (misal: *Preview #01–#09*, *Preview #10–#18*) agar stabil di Google Maps. | P0 |
| **D. Label & Packing** | F-09 | Cetak Stiker Label Sinkron Rute | Generate layout siap cetak per *Time Slot* setelah rute dikunci, berisi: **Kode Time Slot, Zona Otomatis, Kurir & Nomor Urut (misal: SIANG \| Z1 \| K-Budi #01)**, Nama Pelanggan, Alamat Singkat, Patokan, dan kotak peringatan **Alergi/Pantangan** cetak tebal. | P0 |
| **D. Label & Packing** | F-10 | Dukungan Format Printer | Mendukung cetak langsung ke printer *thermal* label (58mm/80mm atau stiker 50x30mm / 70x50mm) maupun ekspor PDF grid A4 (untuk kertas stiker HVS/Tom & Jerry). | P1 |
| **E. Mode Kurir** | F-11 | Daftar Antar & Navigasi 1-per-1 (Mobile Web) | Kurir membuka tautan/akun khusus di HP tanpa install aplikasi dan melihat penugasan **Time Slot & Zona** aktif hari ini (jika tidak kebagian zona, layar menampilkan status *Standby*). Menampilkan daftar kartu pelanggan berurutan (#01 s/d #N). Pada setiap kartu tersedia: detail Nama, Patokan, Porsi/Pantangan, tombol **Navigasi Google Maps (1 Tujuan)** ke koordinat pelanggan tersebut saja, tombol **Chat WA Pelanggan** (template via `wa.me`), dan tombol **Selesai Antar**. Setelah selesai, fokus otomatis lanjut ke kartu berikutnya. | P0 |

---

## 5. Alur Operasional Harian (Core User Flow)

1. **H-1 Sore / Malam (*Cutoff* Perubahan Jadwal & PO):**
   * *Untuk model Langganan Tetap:* Admin memasukkan pelanggan baru (beserta koordinat & *Time Slot*-nya) atau menandai pelanggan yang meminta *skip* untuk besok.
   * *Untuk model Order Harian (atau Hybrid):* Admin memasukkan seluruh order/PO yang masuk untuk tanggal & *Time Slot* esok hari (termasuk jumlah porsi, pilihan menu, pantangan khusus, atau alamat sementara bila berbeda).
   * Sistem otomatis menyatukan seluruh pesanan aktif (langganan & order harian) ke dalam daftar pengiriman esok hari.
2. **Hari-H — Produksi Dapur per Time Slot:** Tim dapur membuka halaman *Kitchen Sheet* dan memilih kloter waktu aktif (misal: *Kloter Siang 10.30–12.30*) untuk melihat total porsi yang harus dimasak beserta rincian pantangan.
3. **Hari-H Jelang Packing (Auto-Zoning, Dispatch & Preview Rute):**
   * Admin memilih **Time Slot** yang akan dikirim, lalu mengklik **"Generate Zona & Rute"**.
   * Sistem mengelompokkan alamat aktif secara otomatis menggunakan Haversine dan menampilkan **Total Zona yang Dibutuhkan** (misal: *3 Zona → Butuh 3 Kurir*) lengkap dengan urutan titik #01 s/d #N di tiap zona.
   * Admin menugaskan kurir yang sedang *ready* ke masing-masing zona (kurir yang tidak mendapat zona tetap *standby* di dapur/hemat operasional).
   * Admin mengklik **"Preview Rute di Google Maps"** per zona untuk memverifikasi kewajaran jalur secara visual di peta, melakukan *drag-and-drop* jika ada penyesuaian, lalu klik **"Kunci Rute"**.
4. **Cetak Label & Susun Kotak:** Admin mencetak stiker label untuk kloter tersebut dengan kode zona dan nomor urut final (#01 s/d #N). Tim packing menempel stiker, lalu menyusun kotak ke tas masing-masing kurir secara terbalik (#N paling bawah, #01 paling atas).
5. **Pengiriman — Eksekusi 1 per 1 oleh Kurir:**
   * Kurir yang mendapat tugas membuka Mode Kurir di browser HP dan melihat kartu **Titik #01** (Nama, Patokan, dan jumlah kotak).
   * Kurir mengklik tombol **"Navigasi"** pada kartu #01 untuk membuka rute Google Maps khusus menuju koordinat pelanggan #01.
   * Setibanya di lokasi, kurir menyerahkan kotak paling atas, lalu kembali ke tab Mode Kurir dan menekan **"Terkirim"**.
   * Kurir mengulangi langkah yang sama untuk **Titik #02**, **#03**, hingga seluruh pesanan pada *Time Slot* tersebut selesai sebelum batas waktu rentang berakhir.
6. **Monitoring Admin:** Dasbor admin memperbarui progres pengiriman per *Time Slot* dan per Zona secara bertahap (misal: *Kloter Siang — Zona 1 (Kurir Budi): 14/15 terkirim*).

---

## 6. Kebutuhan Teknis & Arsitektur (*Zero-Cost Routing*)

* **Platform:** *Progressive Web App* (PWA) berbasis web responsif. Admin bekerja optimal di laptop/tablet untuk pengelolaan data & cetak label, sedangkan kurir mengakses tampilan mobile ringan via browser HP Android/iOS.
* **Arsitektur Peta, Auto-Zoning & Routing Tanpa Biaya API (Rp 0):**
  * **Input Koordinat:** Menggunakan peta gratis **Leaflet + OpenStreetMap** saat pendaftaran pelanggan, ditambah *URL parser* sederhana untuk mengekstrak `lat,lng` langsung dari tautan *Share Location* Google Maps/WhatsApp pelanggan.
  * **Mesin Auto-Zoning (Klasterisasi Dinamis):** Menggunakan kombinasi **Sudut Polar (Sweep Algorithm dari Dapur) + Jarak Haversine** dengan batasan kapasitas (*Capacitated Clustering*) untuk memecah titik aktif menjadi $K$ zona yang padat dan searah tanpa tumpang tindih wilayah.
  * **Mesin Pengurutan Rute:** Di dalam setiap zona hasil klasterisasi, perhitungan jarak **Haversine** digabung algoritma **Nearest Neighbor + 2-opt** dijalankan langsung di kode aplikasi (*client-side* atau *backend* ringan) tanpa ketergantungan API eksternal. Total komputasi klasterisasi + pengurutan untuk 100 titik selesai dalam waktu < 100 milidetik.
  * **URL Preview Rute (Multi-Stop):** Memanfaatkan format *path URL* Google Maps dengan koordinat murni (wajib koordinat, bukan teks alamat, agar karakter `/` pada RT/RW tidak merusak URL):
    ```
    https://www.google.com/maps/dir/{lat_dapur},{lng_dapur}/{lat_1},{lng_1}/{lat_2},{lng_2}/...
    ```
  * **URL Navigasi Eksekusi Kurir (1-per-1):** Setiap kartu pelanggan menggunakan *deep link* tujuan tunggal agar langsung masuk ke navigasi *turn-by-turn* di aplikasi Google Maps kurir (mendukung mode motor sesuai preferensi perangkat kurir):
    ```
    https://www.google.com/maps/dir/?api=1&destination={lat},{lng}
    ```
* **Ketahanan Sinyal & Keamanan Data (*Multi-Tenant Isolation*):** Daftar rute hari ini disimpan di *local cache* browser HP kurir agar detail nama/alamat tetap terbaca saat sinyal melemah. Seluruh data operasional dipisahkan secara ketat per dapur (`kitchen_id`) — setiap akun pengguna (*Owner/Admin*, *Tim Dapur*, maupun *Kurir*) tertempel langsung ke 1 dapur saat login sehingga tidak mungkin terjadi akses lintas dapur (*cross-kitchen*). Khusus akun kurir, akses dibatasi hanya menampilkan daftar pengiriman hari ini pada *time slot* dan zona tugasnya sendiri.

---

## 7. Metrik Keberhasilan (Success Metrics)

* **Efisiensi Operasional Admin:** Waktu rekap harian, pengelompokan zona, pengurutan rute, dan pembuatan label turun minimal **70%** (dari 1–2 jam menjadi < 15 menit per *time slot*).
* **Efisiensi Dispatch Kurir:** Pengurangan jumlah keberangkatan kurir yang tidak perlu (*idle/half-empty trips*) sebesar **15–30%** berkat pembagian zona dinamis sesuai volume pesanan harian.
* **Ketepatan Waktu (*On-Time Delivery*):** Minimal **95%** paket tiba di dalam rentang *Time Slot* yang dijanjikan.
* **Akurasi Dapur & Pengiriman:** Komplain salah pantangan, salah serah kotak, atau salah kirim akibat lupa *skip* turun mendekati **0%**.
* **Retensi Produk:** Minimal **70%** pemilik katering yang mencoba selama 14 hari tetap aktif berlangganan di bulan kedua.

---

## 8. Roadmap Pengembangan Pasca-MVP

* **Fase 2 (Bukti Kirim & Retensi Pelanggan):** Penambahan fitur foto *Proof of Delivery* (PoD) ber-timestamp & GPS yang otomatis terkirim ke WA pelanggan, serta pengingat otomatis H-2 saat kuota langganan pelanggan hampir habis (*renewal alert*).
* **Fase 3 (Keuangan & Manajemen Menu):** Pembuatan tagihan/invoice PDF otomatis per periode langganan, pelacakan status bayar (Lunas/Belum), kalender rotasi menu mingguan, serta opsi integrasi *road-aware routing* (OSRM) untuk pelanggan katering skala besar (>300 porsi/hari).
