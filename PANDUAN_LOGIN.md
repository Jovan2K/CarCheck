# Panduan Login Akun CarCheck

Dokumen ini memuat daftar akun bawaan sistem CarCheck berdasarkan peran (*role*), kredensial login, dan fungsi operasional masing-masing peran.

---

## Ringkasan Kredensial Login

Semua akun menggunakan kata sandi default: **`password`**

> **Aturan Otorisasi & Hak Akses (Role-Based Access Control):**
> 1. **Pengunjung Belum Login (*Guest*)**: Berada dalam mode **hanya-lihat (*view-only*)** — hanya dapat melihat Beranda, Katalog Mobil, Daftar & Detail Laporan, Cetak PDF, dan Komparator Unit; tidak dapat menambah/mengubah mobil, mengajukan permintaan inspeksi, maupun memulai inspeksi.
> 2. **Showroom / Dealer**: Dapat menambah, mengubah, dan menghapus profil kendaraan milik sendiri serta mengajukan permintaan inspeksi — tidak dapat mengisi checklist inspeksi teknis.
> 3. **Calon Pembeli (*End-Buyer*)**: Dapat mengajukan permintaan inspeksi (memperoleh kode akses 6 digit), melihat laporan evaluasi detail (A–E), mengunduh/mencetak PDF resmi, dan membandingkan unit (*side-by-side*) — tidak dapat menambah mobil atau mengisi checklist inspeksi teknis.
> 4. **Inspektur Independen**: Dapat menerima tugas inspeksi di kota kerjanya, memverifikasi kode akses customer, mengisi checklist 6 area (`/inspections/create`), serta merevisi/menghapus laporan miliknya sendiri — tidak dapat menambah mobil atau mengajukan permintaan inspeksi.
> 5. **Admin**: Mengakses **Panel Admin** (`/admin/users`) untuk mendaftarkan akun **Inspektur Independen** baru, menetapkan kota wilayah kerja, mengubah peran pengguna, dan mengelola daftar akun terdaftar.

| Peran (*Role*) | Nama Pengguna | Alamat Email | Kata Sandi | Deskripsi & Akses Utama |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | Admin CarCheck | `admin@carcheck.id` | `password` | Mengelola pengguna melalui Panel Admin (`/admin/users`), mendaftarkan akun Inspektur Independen baru, dan mengatur kota wilayah kerja. |
| **Inspektur Independen** | Budi Santoso | `inspector@carcheck.id` | `password` | Membuat sesi inspeksi baru, mengisi checklist 32 titik temuan 6 area, input catatan teknis, dan verifikasi kelayakan kendaraan. |
| **Inspektur Independen** | Deni Kurniawan | `mechanic@carcheck.id` | `password` | Inspektur kedua untuk peninjauan teknis, evaluasi kondisi mesin & kaki-kaki, serta cetak laporan PDF resmi. |
| **Calon Pembeli** | Siti Rahmawati | `buyer@carcheck.id` | `password` | Konsumen/pembeli mobil bekas; melihat ringkasan skor risiko (A–E), estimasi biaya perbaikan, negosiasi harga, dan komparasi unit side-by-side. |
| **Showroom / Dealer** | Mitra Mobil Showroom | `showroom@carcheck.id` | `password` | Pemilik inventaris mobil; menambahkan data unit mobil (`/cars/create`), mengelola spesifikasi, dan membagikan URL publik laporan inspeksi. |

---

## Alur Penggunaan Berdasarkan Peran

### 1. Akun Inspektur Independen (`inspector@carcheck.id`)
- **Tujuan**: Melakukan pemeriksaan teknis unit mobil bekas secara komprehensif.
- **Fitur Utama**:
  - **Mulai Inspeksi Baru**: Akses menu **"Inspeksi Baru"** (`/inspections/create`), pilih unit mobil yang tersedia, dan tentukan tanggal inspeksi.
  - **Checklist 6 Area Komponen**: Menilai kondisi 32 titik komponen (Mesin, Transmisi, Kaki-Kaki, Sasis/Bodi, Interior/Elektrikal, Pengereman/Dokumen) dengan pilihan status `Good`, `Warning`, atau `Critical`.
  - **Estimasi Biaya & Foto Kerusakan**: Memasukkan perkiraan biaya restorasi komponen bermasalah dan mengunggah foto bukti fisik.
  - **Cetak Laporan Resmi**: Membuka lembar laporan siap cetak format A4 (`/inspections/{id}/print`).

### 2. Akun Calon Pembeli (`buyer@carcheck.id`)
- **Tujuan**: Menganalisis risiko pembelian dan membandingkan beberapa opsi mobil bekas sebelum transaksi.
- **Fitur Utama**:
  - **Dashboard Analitik**: Melihat ringkasan unit aman (*Low Risk*), perhatian (*Moderate Risk*), dan waspada (*High Risk*).
  - **Detail Laporan Standar Otospector**: Mengakses `/inspections/{id}` atau `/cars/{slug}/report` untuk memeriksa sertifikasi *Bebas Banjir*, *Bebas Tabrakan Besar*, serta rincian temuan komponen.
  - **Komparator Mobil**: Membuka `/compare` untuk membandingkan 2 atau 3 mobil secara berdampingan (harga penawaran, estimasi perbaikan, rasio risiko, dan grade keseluruhan).

### 3. Akun Showroom / Dealer (`showroom@carcheck.id`)
- **Tujuan**: Mendaftarkan inventaris unit mobil yang akan dijual dan menampilkan transparansi inspeksi kepada calon pembeli.
- **Fitur Utama**:
  - **Tambah Profil Mobil**: Akses `/cars/create` untuk mengisi identitas lengkap kendaraan (Merek, Model, Tahun, Nopol, Transmisi, Odometer, VIN/Rangka, No Mesin, Dokumen STNK/BPKB, dan Foto Unit).
  - **Kelola Data Unit**: Mengubah atau memperbarui informasi mobil yang terdaftar (`/cars/{id}/edit`).

---

## Pendaftaran Akun Baru

Selain menggunakan akun bawaan di atas, Anda juga dapat mendaftarkan akun baru melalui halaman **Registrasi** (`/register`):
1. Buka tautan `/register`.
2. Masukkan Nama Lengkap, Email, Nomor Telepon, Peran (*Inspektur Independen*, *Calon Pembeli*, atau *Showroom / Dealer*), dan Kata Sandi.
3. Setelah berhasil mendaftar, sistem akan langsung mengarahkan Anda ke Dashboard aplikasi.
