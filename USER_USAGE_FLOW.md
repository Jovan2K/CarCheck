# User Usage Flow — CarCheck

Dokumen ini menjelaskan alur penggunaan aplikasi **CarCheck** secara menyeluruh berdasarkan peran pengguna (*Role-Based Access Control*), mulai dari pengunjung tanpa login hingga alur lengkap permintaan inspeksi, verifikasi lapangan, dan penerbitan laporan PDF.

---

## 1. Diagram Alur Utama (*End-to-End Flow*)

```mermaid
flowchart TD
    G[Pengunjung / Guest] -->|Mode Hanya-Lihat| PUB[Beranda, Katalog Mobil, Laporan Inspeksi, Cetak PDF, Komparator]
    G -->|Daftar Akun| REG["/register (Calon Pembeli / Showroom)"]
    G -->|Masuk| LOG["/login"]

    ADM[Admin CarCheck] -->|Panel Admin /admin/users| ADD_INSP[Daftarkan / Tetapkan Akun Inspektur & Kota Kerja]
    ADD_INSP --> INSP[Inspektur Independen]

    DEALER[Showroom / Dealer] -->|Tambah Unit| CAR_NEW["/cars/create (Upload Foto & Data Unit)"]
    DEALER -->|Ajukan Inspeksi| REQ_NEW["/inspection-requests/create"]
    BUYER[Calon Pembeli] -->|Ajukan Inspeksi| REQ_NEW

    REQ_NEW --> CODE["Sistem Menghasilkan Kode Akses 6 Digit (Status: Menunggu)"]
    CODE --> TASK["Tugas Muncul di Inspektur Kota yang Sama (/inspection-requests)"]
    INSP -->|Ambil Tugas| ACC["Status: Diambil Inspektur"]
    ACC -->|Verifikasi Kode 6 Digit di Lokasi| VER["Status: Terverifikasi -> Buka /inspections/create"]
    VER -->|Isi Checklist 6 Area + Upload Foto Temuan| SAVE["Simpan Laporan Inspeksi"]
    SAVE --> CALC["Kalkulasi Otomatis Skor (A-E), Risk Index & Harga Negosiasi"]
    CALC --> REPORT["Laporan Resmi (/inspections/{id}) & Cetak PDF (/inspections/{id}/print)"]
```

---

## 2. Alur Penggunaan Berdasarkan Peran

### A. Pengunjung (*Guest* / Belum Login) — Mode Hanya-Lihat (*View-Only*)
Pengunjung dapat melihat informasi publik tanpa perlu login, namun tidak dapat menambah, mengubah, atau mengajukan inspeksi:
1. Membuka **Beranda** (`/`) atau **Katalog Data Mobil** (`/cars`) untuk mencari unit berdasarkan merek, model, nomor polisi, nomor rangka, atau transmisi.
2. Membuka detail unit (`/cars/{id}`) dan mengklik gambar kendaraan maupun foto temuan untuk memperbesar tampilan (*Lightbox & Zoom Detail 2x*).
3. Melihat **Daftar Laporan Inspeksi** (`/inspections`), detail laporan lengkap (`/inspections/{id}` atau `/cars/{slug}/report`), serta **Komparator Unit** (`/compare`).
4. Mengunduh/mencetak laporan ke format A4 PDF lewat tombol cetak (`/inspections/{id}/print`) beserta foto kendaraan dan lampiran foto temuan.
5. Untuk melakukan aksi transaksional, pengunjung diarahkan ke halaman **Masuk** (`/login`) atau **Daftar** (`/register`).

---

### B. Admin CarCheck
Akun Admin (`admin@carcheck.id`) bertugas mengelola akun dan menerbitkan akses **Inspektur Independen**:
1. Login melalui `/login` menggunakan akun Admin.
2. Membuka menu **Panel Admin** (`/admin/users`) atau tombol **+ Tambah Inspektur**.
3. Mengisi form **Daftarkan Akun Inspektur / Pengguna Baru** (Nama, Email, No. HP, **Kota Wilayah Kerja**, Peran `Inspektur Independen`, dan Kata Sandi Awal).
4. Memfilter atau mencari akun terdaftar, serta mengubah peran/kota wilayah kerja pengguna yang sudah ada.
5. Menghapus akun yang tidak diperlukan (sistem melindungi agar Admin tidak dapat menurunkan peran atau menghapus akunnya sendiri yang sedang aktif).

---

### C. Showroom / Dealer
Peran pedagang mobil bekas untuk mendaftarkan stok unit dan mengajukan pemeriksaan:
1. Daftar di `/register` dengan memilih peran **Pedagang Mobil Bekas (Showroom)**, lalu login.
2. Klik **+ Tambah Mobil** (`/cars/create`) untuk mengisi spesifikasi kendaraan (Merek, Model, Tahun, Nopol, Transmisi, Odometer, Harga Penawaran, VIN/Rangka, No. Mesin, Dokumen) dan mengunggah foto utama unit.
3. Mengelola (edit/hapus) unit kendaraan miliknya sendiri melalui `/cars/{id}/edit`.
4. Mengajukan pemeriksaan resmi unit melalui **Ajukan Inspeksi** (`/inspection-requests/create`) untuk mendapatkan kode akses verifikasi 6 digit.

---

### D. Calon Pembeli (*End-Buyer*)
Peran konsumen untuk memesan inspeksi unit incaran dan mengevaluasi kelayakan pembelian:
1. Daftar di `/register` dengan memilih peran **End-Buyer (Calon Pembeli Pribadi)**, lalu login.
2. Membuka **Ajukan Inspeksi** (`/inspection-requests/create`), memilih mobil yang akan diperiksa, menentukan kota lokasi unit, alamat detail, dan jadwal pilihan.
3. Setelah mengirim permintaan, sistem menampilkan **Kode Akses 6 Digit** di halaman detail permintaan (`/inspection-requests/{id}`).
4. Memberikan kode akses 6 digit tersebut kepada Inspektur saat inspeksi berlangsung di lokasi (pemohon juga dapat membuat ulang kode atau membatalkan permintaan selama tugas belum diambil/diverifikasi).
5. Setelah inspeksi selesai, Calon Pembeli memeriksa skor grade (`A`–`E`), status *Bebas Banjir* & *Bebas Tabrakan Besar*, daftar temuan biaya perbaikan, **Harga Negosiasi Ideal**, membandingkan unit di `/compare`, dan mencetak PDF resmi.

---

### E. Inspektur Independen
Akun yang didaftarkan oleh Admin untuk melakukan pemeriksaan fisik di lapangan:
1. Login menggunakan akun **Inspektur Independen** (`inspector@carcheck.id` untuk wilayah Jakarta, `mechanic@carcheck.id` untuk wilayah Bandung, atau akun baru buatan Admin).
2. Membuka menu **Tugas Inspeksi** (`/inspection-requests`) untuk melihat daftar permintaan inspeksi yang masuk di kota wilayah kerjanya.
3. Klik **Ambil Tugas** pada permintaan yang tersedia (`POST /inspection-requests/{id}/accept`).
4. Saat tiba di lokasi unit, masukkan **Kode Akses 6 Digit** dari pemohon (`POST /inspection-requests/{id}/verify`) untuk membuka sesi inspeksi.
5. Mengisi formulir checklist 6 area (`/inspections/create`):
   - **Mesin**, **Transmisi**, **Kaki-Kaki**, **Struktur Bodi**, **Interior**, dan **Pengereman**.
   - Menentukan kondisi tiap item (`Good`, `Warning`, `Critical`), estimasi biaya perbaikan, deskripsi temuan, dan mengunggah foto bukti kerusakan.
6. Menyimpan laporan; sistem otomatis menghitung `overall_grade` (`A`–`E`), `overall_risk_level` (`Low`, `Moderate`, `High`), `total_repair_cost`, serta menyinkronkan status tugas menjadi selesai.
7. Inspektur dapat memperbarui catatan, menambah/menghapus item temuan (`/inspections/{id}/items`), atau mengedit laporan miliknya sendiri di `/inspections/{id}/edit`.

---

## 3. Ringkasan Hak Akses per Rute

| Fitur / Rute | Guest | Calon Pembeli | Showroom / Dealer | Inspektur Independen | Admin |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Lihat Beranda, Katalog, Laporan, Komparator, Cetak PDF | Ya | Ya | Ya | Ya | Ya |
| Tambah / Edit / Hapus Mobil (`/cars/create`, dll.) | Tidak | Tidak | Ya *(milik sendiri)* | Tidak | Tidak |
| Ajukan Permintaan Inspeksi (`/inspection-requests/create`) | Tidak | Ya | Ya | Tidak | Tidak |
| Ambil Tugas & Verifikasi Kode (`/inspection-requests`) | Tidak | Tidak | Tidak | Ya *(sesuai kota)* | Tidak |
| Isi Checklist & Kelola Laporan Inspeksi (`/inspections/create`) | Tidak | Tidak | Tidak | Ya *(milik sendiri)* | Tidak |
| Kelola Pengguna & Daftar Akun Inspektur (`/admin/users`) | Tidak | Tidak | Tidak | Tidak | Ya |
