# Rencana Pengembangan Bisnis & Fitur Masa Depan (Product & Business Roadmap)

Dokumen ini memuat rangkuman pencapaian restrukturisasi bisnis saat ini serta **katalog opsi pengembangan strategis masa depan** untuk platform **CBT Edupongo**. Dokumen ini berfungsi sebagai panduan acuan (*reference guide*) ketika tim siap mengeksekusi fitur-fitur lanjutan.

---

## 1. Pencapaian Fase Saat Ini (Current Accomplishments)

Sebelum melangkah ke fitur berikutnya, fondasi bisnis utama telah berhasil dibangun:

| Komponen | Status | Penjelasan Singkat |
| :--- | :---: | :--- |
| **Restrukturisasi Monetisasi** | ✅ Selesai | Paket langganan kini memiliki batasan kuota kapasitas siswa (`max_students`) dan tipe tagihan (`billing_type: one_time vs annual_school`). |
| **Pemisahan Peran Paket** | ✅ Selesai | Guru mandiri hanya melihat paket per jam/sesi. Admin sekolah disajikan opsi unggulan **Lisensi Tahunan Sekolah (Dana BOS)** di samping paket eceran. |
| **Proteksi Kapasitas Server** | ✅ Selesai | Validasi kuota di `ActivationService` menolak siswa baru jika kuota penuh, namun mengizinkan siswa lama untuk masuk kembali (*re-entry*) tanpa memotong kuota ganda. |
| **Free Trial 1 Sesi (Ketat 2 Jam)** | ✅ Selesai | Guru baru mendapatkan 1 token gratis (durasi 2 jam, maks. 40 siswa). Token menunggu jadwal dan terkunci tepat 2 jam sejak dimulai. |
| **Kampanye Promosi Fleksibel** | ✅ Selesai | Super Admin dapat membuat kampanye promo baru kapan saja (`promotional_campaigns`), menentukan tanggal mulai/berakhir, membatasi kuota klaim guru, dan banner promo tampil otomatis di halaman registrasi. |

---

## 2. Katalog Opsi Pengembangan Masa Depan (Future Options)

```mermaid
graph TD
    subgraph FaseLanjutan ["Katalog Opsi Pengembangan Selanjutnya"]
        O1["OPSI 1: Master Data Siswa & Roster Kelas\n(Integritas Data, Anti-Joki, Presensi Resmi)"]
        O2["OPSI 2: Dokumen SPJ & Proforma Invoice BOS\n(Pencairan Anggaran Institusi Sekolah)"]
        O3["OPSI 3: Remote Instant Unblock Proctoring\n(Buka Blokir Jarak Jauh Tanpa Token 6 Digit)"]
        O4["OPSI 4: Sinkronisasi Nilai & Analisis Asesmen\n(Tarik Hasil Ujian & Rapor Daya Serap)"]
    end

    O1 --> O2
    O1 --> O3
    O3 --> O4
```

---

### OPSI 1: Master Data Siswa & Roster Kelas (*Integritas Data & Anti-Joki*)
> **Tingkat Prioritas: TINGGI (Fondasi Kredibilitas Platform)**

#### 1. Latar Belakang & Masalah
Saat ini siswa bebas mengetikkan nama di aplikasi Flutter (*free-text input*).
* **Risiko**: Rentan salah ketik (*typo*), nama samaran, siswa menggunakan nama temannya (joki ujian), dan rekapitulasi nilai/kehadiran sulit dipetakan ke buku induk sekolah atau sistem Dapodik.

#### 2. Rancangan Solusi
1. **Skema Database**:
   * Tabel `classes`: ID kelas, tingkat (X, XI, XII), nama kelas (contoh: *X MIPA 1*), tahun ajaran, dan `school_id`.
   * Tabel `students`: ID siswa, `school_id`, `class_id`, NISN, nomor induk (NIS), nama lengkap, jenis kelamin, status aktif.
2. **Fitur Unggah Roster (Bulk Excel / CSV Import)**:
   * Admin Sekolah atau Guru dapat mengunggah file template Excel sederhana berisi kolom: `NISN`, `NIS`, `Nama Lengkap`, `Kelas`, `Jenis Kelamin`.
3. **Validasi Presensi di Aplikasi Flutter**:
   * Siswa tidak lagi mengetik nama bebas. Siswa memasukkan **NISN + Token Kelas**, atau memilih kelas lalu memilih namanya dari daftar peserta.
4. **Output Bisnis & Administrasi**:
   * **Ekspor Berita Acara Pelaksanaan Ujian (PDF)** resmi.
   * **Daftar Hadir Ujian Siswa (Presensi)** lengkap dengan tanda tangan pengawas dan stempel digital sekolah.

---

### OPSI 2: Generator Dokumen SPJ & Proforma Invoice Dana BOS (*B2B Sales Closing Engine*)
> **Tingkat Prioritas: TINGGI (Pendorong Pendapatan Terbesar)**

#### 1. Latar Belakang & Kebutuhan Regulasi
Sekolah di Indonesia memiliki anggaran ratusan juta rupiah per tahun dari **Dana BOS (Bantuan Operasional Sekolah)** yang komponen pembiayaannya wajib mencakup *Asesmen dan Evaluasi Pembelajaran*.
Namun, bendahara sekolah dan kepala sekolah **tidak bisa mencairkan uang** tanpa kelengkapan berkas SPJ standar kementerian (ARKAS/SIPLah).

#### 2. Rancangan Solusi
Menyediakan modul pencetakan dokumen legal di menu Admin Sekolah:
1. **Surat Penawaran Kerjasama Lisensi Tahunan**:
   * Surat resmi penawaran sistem ujian anti-curang tingkat institusi ber-kop surat platform.
2. **Proforma Invoice & Kuitansi Resmi**:
   * Nomor tagihan baku, NPWP, rincian biaya per siswa (contoh: *600 siswa × Rp 20.000 = Rp 12.000.000*), nomor rekening bank resmi perusahaan, dan meterai digital.
3. **Berita Acara Serah Terima (BAST) Pekerjaan Perangkat Lunak**:
   * Dokumen serah terima penggunaan akun dan token CBT untuk lampiran pembukuan SPJ Dana BOS.

---

### OPSI 3: *Remote Instant Unblock* dari Dashboard Guru (*Efisiensi Pengawas*)
> **Tingkat Prioritas: MENENGAH (Kenyamanan Pengguna di Kelas)**

#### 1. Latar Belakang & Masalah
Saat ini, jika siswa terindikasi melanggar (pindah tab, split screen, floating window), aplikasi terkunci dan membutuhkan **Violation Token (6 digit acak)** yang berganti setiap 5 menit.
Jika jaringan lab lambat atau ada 10 siswa terblokir serempak, guru pengawas panik karena harus mendatangi meja satu per satu dan membacakan kode 6 digit berulang kali.

#### 2. Rancangan Solusi
1. **Aksi Satu Klik (*One-Click Action*)**:
   * Di dashboard monitoring guru, pada baris siswa yang terblokir, terdapat tombol **"Buka Blokir Jarak Jauh"**.
2. **Protokol Komunikasi Real-Time**:
   * Menggunakan *Lightweight Long-Polling* atau *WebSocket (Pusher / Laravel Reverb)*: Aplikasi Flutter siswa mengecek status sesi setiap beberapa detik saat terblokir.
   * Begitu guru menekan tombol di web, aplikasi siswa langsung membuka kunci secara otomatis dalam hitungan detik tanpa siswa harus mengetik kode apa pun.

---

### OPSI 4: Sinkronisasi Nilai & Analisis Hasil Asesmen (*Retention Lock-In*)
> **Tingkat Prioritas: MENENGAH - PANJANG (Nilai Tambah Jangka Panjang)**

#### 1. Latar Belakang
Platform saat ini hanya menjadi *secure browser wrapper*. Setelah ujian selesai, guru kembali ke Google Forms/Google Sheets untuk memeriksa skor. Platform kehilangan keterikatan (*stickiness*) begitu ujian berakhir.

#### 2. Rancangan Solusi
1. **Integrasi Hasil Skor**:
   * Menyediakan Google Sheets Add-on atau webhook sync untuk menarik nilai ujian siswa kembali ke dashboard CBT Edupongo.
2. **Rapor Statistik Asesmen Instan**:
   * Distribusi skor siswa (Tertinggi, Terendah, Rata-rata).
   * Ketuntasan Belajar Minimal (KBM / KKM).
   * Analisis butir soal: mendeteksi soal mana yang paling banyak dijawab salah oleh siswa (indikator materi yang perlu remedial).

---

## 3. Matriks Keputusan & Rekomendasi Urutan Eksekusi

| Opsi | Estimasi Usaha | Dampak Bisnis | Kapan Waktu Terbaik Eksekusi? |
| :--- | :---: | :---: | :--- |
| **Opsi 1 (Master Data Siswa)** | Sedang (3-4 hari) | ⭐⭐⭐⭐⭐ (Sangat Tinggi) | **Fase Berikutnya:** Diperlukan agar laporan ujian tidak rentan duplikasi nama dan joki. |
| **Opsi 2 (Dokumen SPJ BOS)** | Rendah (1-2 hari) | ⭐⭐⭐⭐⭐ (Sangat Tinggi) | Saat mulai menawarkan proposal ke Kepala Sekolah / Dinas Pendidikan. |
| **Opsi 3 (Remote Unblock)** | Sedang (2-3 hari) | ⭐⭐⭐⭐ (Tinggi) | Saat aplikasi Flutter masuk tahap pembaruan integrasi protokol ujian. |
| **Opsi 4 (Analisis Nilai)** | Besar (1-2 minggu) | ⭐⭐⭐⭐ (Tinggi) | Setelah sekolah-sekolah mulai rutin mengadakan ujian harian di platform. |

---

*Dokumen ini diperbarui secara berkala seiring pertumbuhan dan kebutuhan komersialisasi platform CBT Edupongo.*
