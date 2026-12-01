# Estimasi Rencana Anggaran Biaya (RAB) Rumah Tinggal

Aplikasi web alat hitung (kalkulator) untuk mengestimasi **Rencana Anggaran Biaya (RAB) Pembangunan Rumah Tinggal** berbasis Laravel dan Blade. Proyek ini dikembangkan untuk tugas mata kuliah Rekayasa Perangkat Lunak (RPL).

Aplikasi ini beroperasi murni sebagai **alat hitung statis tanpa database** (tanpa login, tanpa role, tanpa CRUD, tanpa model/migrasi database). Seluruh data acuan bersumber dari file JSON standar AHSP PU.

---

## 1. Panduan Instalasi & Menjalankan Aplikasi

Pastikan di lingkungan lokal sudah terpasang:
- PHP >= 8.2
- Composer
- Node.js & npm

Ikuti langkah-langkah berikut di terminal:

```bash
# 1. Clone atau masuk ke direktori proyek
cd web-rab

# 2. Pasang dependensi PHP (Composer)
composer install

# 3. Salin konfigurasi environment (.env)
cp .env.example .env

# 4. Generate Application Key Laravel
php artisan key:generate

# 5. Pasang dependensi JavaScript & build aset CSS (Tailwind)
npm install
npm run build

# 6. Jalankan server lokal
php artisan serve
```

Aplikasi dapat langsung diakses di browser melalui: `http://localhost:8000`

> **Catatan Konfigurasi:** Di dalam `.env`, konfigurasi penyimpanan menggunakan:
> ```env
> SESSION_DRIVER=file
> CACHE_STORE=file
> QUEUE_CONNECTION=sync
> ```
> Hal ini memastikan Laravel tidak memerlukan server database (MySQL/PostgreSQL) sama sekali.

---

## 2. Struktur Folder & Arsitektur Kode

Arsitektur aplikasi dirancang sederhana, modular, dan memisahkan logika kalkulasi agar mudah diuji (*testable*):

```
web-rab/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── RabController.php          # Controller tipis, memanggil service & render view
│   │   └── Requests/
│   │       └── HitungRabRequest.php       # Validasi input formulir (pesan error bahasa Indonesia)
│   └── Services/
│       ├── DataRepository.php             # Membaca & meng-cache data JSON (komponen, ahsp, daerah)
│       └── RabCalculator.php              # Logika murni perhitungan matematis RAB & terbilang
├── resources/
│   ├── data/                              # Data master aplikasi
│   │   ├── komponen.json                  # Data harga bahan dan upah
│   │   ├── ahsp.json                      # Koefisien AHSP per satuan pekerjaan (Divisi A - J)
│   │   └── daerah.json                    # Daftar daerah dan faktor kemahalan (IKK)
│   └── views/
│       ├── layouts/
│       │   └── app.blade.php              # Layout utama + CSS cetak (@media print)
│       └── rab/
│           ├── form.blade.php             # Formulir input RAB + fitur "Isi Contoh"
│           └── hasil.blade.php            # Tampilan rincian RAB, rekapitulasi, cetak, & unduh CSV
├── routes/
│   └── web.php                            # Definisi rute: GET /, POST /hitung, GET /hasil/export-csv
├── tests/
│   ├── Unit/
│   │   └── RabCalculatorTest.php          # Pengujian unit formula hitung, faktor daerah, & terbilang
│   └── Feature/
│       └── HitungRabTest.php              # Pengujian integrasi request, validasi, dan export CSV
└── README.md
```

---

## 3. Rumus Perhitungan RAB

Perhitungan dilakukan secara konsisten menggunakan tipe data float/bilangan riil tanpa pembulatan di tengah alur proses, kecuali pada grand total akhir:

1. **Harga Satuan Pekerjaan**:
   $$\text{Harga Satuan} = \left(\sum (\text{Koefisien}_i \times \text{Harga Komponen}_i)\right) \times \text{Faktor Daerah}$$
2. **Jumlah Harga Item**:
   $$\text{Jumlah Harga Item} = \text{Volume} \times \text{Harga Satuan Pekerjaan}$$
3. **Subtotal Divisi**:
   $$\text{Subtotal Divisi} = \sum \text{Jumlah Harga Item dalam Divisi tersebut}$$
4. **Total Biaya Langsung**:
   $$\text{Total Biaya Langsung} = \sum \text{Subtotal Seluruh Divisi (A s/d J)}$$
5. **Overhead & Profit**:
   $$\text{Biaya Overhead} = \frac{\text{Persen Overhead}}{100} \times \text{Total Biaya Langsung}$$
   *(Default: 10%, dapat disesuaikan user dalam rentang 0% - 25%)*
6. **Subtotal**:
   $$\text{Subtotal} = \text{Total Biaya Langsung} + \text{Biaya Overhead}$$
7. **PPN**:
   $$\text{Biaya PPN} = \frac{\text{Persen PPN}}{100} \times \text{Subtotal}$$
   *(Default: 11%, dapat disesuaikan user dalam rentang 0% - 15%)*
8. **Grand Total**:
   $$\text{Grand Total} = \text{round}(\text{Subtotal} + \text{PPN}, -3)$$
   *(Dibulatkan ke ribuan terdekat)*
9. **Terbilang & Biaya per m²**:
   - Angka Grand Total dikonversi ke kalimat bahasa Indonesia (contoh: *"Seratus dua puluh dua juta seratus ribu rupiah"*).
   - Jika luas bangunan diisi: $\text{Biaya per m}^2 = \frac{\text{Grand Total}}{\text{Luas Bangunan}}$.
   - Pekerjaan dengan volume 0 atau kosong diabaikan dari tabel perhitungan.

---

## 4. Cara Mengganti & Memperbarui Data Master

Aplikasi ini **tidak memiliki antarmuka admin/CRUD database**. Semua penyesuaian harga, koefisien, dan wilayah dilakukan langsung dengan mengedit file JSON pada direktori `resources/data/`:

1. **`resources/data/komponen.json`**:
   - Berisi daftar harga material bahan dan upah tenaga kerja acuan (Kota Bandung).
   - Untuk memperbarui harga satuan bahan/upah, ubah nilai pada key `"harga"` untuk komponen terkait.
2. **`resources/data/ahsp.json`**:
   - Berisi daftar divisi (A - J), nama pekerjaan, satuan, serta koefisien kebutuhan bahan dan upah per satuan pekerjaan.
   - Untuk menyesuaikan analisa pekerjaan, ubah koefisien pada objek `"koef"`.
3. **`resources/data/daerah.json`**:
   - Berisi daftar nama daerah dan nilai `"faktor"` kemahalan relatif terhadap wilayah acuan ($1.00$).
   - Anda dapat menambah kota baru atau mengubah indeks faktor kemahalan sesuai Indeks Kemahalan Konstruksi (IKK) BPS terkini.

---

## 5. Menjalankan Pengujian Otomatis (Testing)

Seluruh pengujian unit dan fitur telah disiapkan dengan PHPUnit. Jalankan perintah:

```bash
php artisan test
```

Cakupan pengujian meliputi:
- **`RabCalculatorTest` (Unit)**:
  - Perhitungan harga satuan pekerjaan dari koefisien $\times$ harga komponen (angka eksplisit).
  - Perkalian faktor kemahalan daerah.
  - Pengabaian pekerjaan bervolume 0 atau kosong.
  - Perhitungan overhead, PPN, dan pembulatan ke ribuan terdekat.
  - Akurasi fungsi terbilang (0, 1.000, 125.000.000, 1.250.500).
- **`HitungRabTest` (Feature)**:
  - Akses halaman formulir (status HTTP 200).
  - Submit POST valid menghasilkan grand total dan ringkasan.
  - Validasi error ketika daerah tidak valid atau volume bernilai negatif.
  - Endpoint export CSV mengembalikan header `Content-Type: text/csv`.
