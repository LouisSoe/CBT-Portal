# Alur Bisnis Role Sekolah (School Admin) & Keterkaitannya dengan Guru dan Super Admin

Dokumen ini menjelaskan rancangan alur bisnis, tata kelola data, serta interaksi fitur antara **Admin Sekolah (`school_admin`)**, **Guru (`teacher`)**, dan **Super Admin (`admin`)** pada ekosistem platform **CBT Edupongo**.

---

## 1. Ikhtisar Arsitektur Peran (Role Overview)

Sistem CBT Edupongo memiliki 3 peran utama di sisi Web Portal dan 1 peran pengguna di sisi Aplikasi Klien (Android / Flutter):

```mermaid
flowchart TD
    SA["Super Admin (Platform)"] -->|Kelola Lisensi & Master Paket| SCH["Admin Sekolah (Institusi)"]
    SA -->|Kelola Akun Guru Bebas| T_IND["Guru Mandiri"]
    SCH -->|Buatkan Akun & Bagikan Token| T_SCH["Guru Anggota Sekolah"]
    SCH -->|Sediakan Bank Soal Sekolah| T_SCH
    T_SCH -->|Bagikan Token Kelas / Pengawas Ujian| STU["Siswa (Aplikasi Android Kiosk)"]
    T_IND -->|Bagikan Token Kelas Mandiri| STU
```

1. **Super Admin (Admin Platform):**
   - Bertanggung jawab atas kesehatan platform secara menyeluruh.
   - Menentukan master paket langganan (`plan_options`) beserta tarif dan durasi jam aktif token.
   - Mengelola master sekolah (`schools`), aktivasi/deaktivasi sekolah, dan akun pengguna global.
2. **Admin Sekolah (`school_admin`):**
   - Bertindak atas nama institusi / sekolah tertentu (terikat ke 1 entitas `school_id`).
   - Membuat dan mengelola akun guru di bawah naungan sekolahnya (tanpa perlu sistem undangan email yang rumit).
   - Membeli token ujian kelas secara kolektif dengan sistem Virtual Account Midtrans (skema pembayaran sama dengan guru biasa).
   - Mengalokasikan (*assign*) token langganan yang sudah dibeli ke guru-guru pengawas sekolah.
   - Menyediakan Bank URL Ujian Sekolah (soal ujian terpusat tingkat sekolah).
   - Melakukan monitoring terpusat real-time terhadap seluruh sesi ujian siswa yang berlangsung di sekolahnya dan mengunduh rekapitulasi kehadiran (CSV).
3. **Guru Pengawas / Pengajar (`teacher`):**
   - **Guru Mandiri:** Membeli token sendiri dan menggunakan Bank Soal miliknya sendiri.
   - **Guru Sekolah:** Menggunakan token kelas yang telah dibelikan dan ditugaskan oleh Admin Sekolah. Guru dapat menggunakan soal dari Bank Soal Sekolah atau soal miliknya sendiri.
   - Mengoperasikan pengawasan kelas: rotasi Token Pelanggaran (5 menit) dan Token Keluar Ujian.
4. **Siswa (Klien Android Kiosk Mode):**
   - Memasukkan token kelas dari guru/sekolah ke aplikasi CBT Android.
   - Menjalani ujian dalam mode kiosk terkunci (*lockdown*).
   - Jika melanggar (keluar aplikasi), layar langsung terkunci dan wajib memasukkan token pelanggaran. Jika melanggar melebihi batas toleransi `max_violations`, siswa langsung didiskualifikasi/diblokir permanen.

---

## 2. Alur Bisnis End-to-End Role Sekolah

```mermaid
sequenceDiagram
    autonumber
    actor SuperAdmin as Super Admin
    actor SchoolAdmin as Admin Sekolah
    actor Teacher as Guru Pengawas
    actor Student as Siswa (Android)

    Note over SuperAdmin,SchoolAdmin: 1. Onboarding Sekolah
    SuperAdmin->>SchoolAdmin: Mendaftarkan data Sekolah & Akun Admin Sekolah
    
    Note over SchoolAdmin,Teacher: 2. Manajemen Tenaga Pendidik
    SchoolAdmin->>SchoolAdmin: Tambahkan Akun Guru (Nama, Username, Password, NIP)
    SchoolAdmin-->>Teacher: Menyerahkan kredensial akun guru

    Note over SchoolAdmin: 3. Pengadaan Bank Soal Sekolah
    SchoolAdmin->>SchoolAdmin: Input Bank URL Ujian Sekolah (Google Form / CBT Eksternal) + Aturan Toleransi Pelanggaran

    Note over SchoolAdmin: 4. Pengadaan Token Kolektif
    SchoolAdmin->>SchoolAdmin: Pilih Paket Token & Bayar via Virtual Account Midtrans
    SchoolAdmin->>SchoolAdmin: Assign Token ke Guru Pengawas (Opsional: Kunci ke Soal Sekolah)

    Note over Teacher,Student: 5. Pelaksanaan Ujian
    Teacher-->>Student: Membagikan Kode Token Kelas
    Student->>Student: Aktivasi Token di Android & Mengerjakan Ujian
    alt Siswa Melanggar (Keluar Aplikasi) <= max_violations
        Student->>Teacher: Meminta Token Pelanggaran
        Teacher-->>Student: Berikan Token Pelanggaran (Masa Aktif 5 Menit)
        Student->>Student: Membuka kunci & lanjut ujian
    else Siswa Melanggar > max_violations
        Student->>Student: BLOKIR PERMANEN (Ujian Gugur)
    end

    Note over SchoolAdmin,Teacher: 6. Monitoring & Rekapitulasi
    SchoolAdmin->>SchoolAdmin: Pantau live feed ujian seluruh kelas sekolah & Export CSV Kehadiran
```

### Tahap 1: Onboarding Sekolah
- Sekolah didaftarkan dengan data identitas legal: Nama Sekolah, NPSN (8 digit unik), Kota, dan Slug.
- Akun Admin Sekolah dibuat dengan flag `is_school_admin = true` dan terasosiasi langsung dengan `school_id`.

### Tahap 2: Manajemen Guru Sekolah
- Admin Sekolah mendaftarkan akun guru-guru pengawas melalui menu **Kelola Guru**.
- Data guru mencakup: Nama Lengkap, Username, Email (opsional), NIP/No. Pegawai, dan Password awal.
- Admin Sekolah dapat mengaktifkan, menonaktifkan, atau mereset password akun guru sewaktu-waktu.

### Tahap 3: Pengadaan Bank Soal / URL Ujian Sekolah
- Sekolah yang menyelenggarakan ujian bersama (misal UTS, UAS, Ujian Sekolah Terpusat) dapat memasukkan tautan form ujian eksternal (Google Forms, Quizizz, Moodle, dsb.) ke dalam **Bank URL Ujian Sekolah**.
- Admin Sekolah menentukan aturan keamanan:
  - **Toleransi Pelanggaran:** 1x, 2x (standar), atau 3x toleransi sebelum diblokir permanen.
  - **Status Aktif:** Toggle ketersediaan soal.

### Tahap 4: Pembelian Token Langganan oleh Sekolah
- Admin Sekolah membeli token menggunakan alur yang sama persis dengan guru mandiri (tidak ada perbedaan harga atau metode pembayaran).
- Menggunakan payment gateway Midtrans (BCA VA, BRI VA, Mandiri E-Channel).
- Setelah pembayaran lunas, token 32 karakter hex otomatis diterbitkan dan siap dialokasikan.

### Tahap 5: Penugasan (*Assign*) Token & Fleksibilitas Ujian
Pada menu **Token Guru (`/school/token`)**, Admin Sekolah memiliki kendali penuh:
1. **Model Terpusat (Sekolah Mengunci Soal):**
   - Admin Sekolah memilih Guru Pengawas (misal: *Pak Budi*) **DAN** memilih Soal Ujian (misal: *PAS Biologi Kelas 10*).
   - Siswa yang memasukkan token ini akan **langsung otomatis diarahkan** ke soal *PAS Biologi Kelas 10*. Guru pengawas tidak perlu repot menyetel URL ujian lagi.
2. **Model Delegasi (Diserahkan ke Guru):**
   - Admin Sekolah memilih Guru Pengawas (misal: *Bu Siti*), namun pilihan soal dibiarkan **"— Ikuti Ujian Aktif Milik Guru —"**.
   - Di dashboard Bu Siti, token tersebut akan muncul dengan badge **`Dari Sekolah`**. Siswa akan diarahkan ke soal aktif yang dipilih sendiri oleh Bu Siti di menu gurunya.

### Tahap 6: Pengawasan & Monitoring Real-time
- Selama ujian berjalan, Admin Sekolah dapat memantau seluruh aktivitas siswa lintas kelas melalui menu **Monitoring Ujian (`/school/monitoring`)**.
- Fitur darurat: Admin Sekolah dapat mengakhiri sesi pengerjaan siswa tertentu secara individu atau mengakhiri seluruh sesi secara serentak (*End All*).
- Riwayat sesi siswa dapat diunduh dalam format spreadsheet Excel/CSV via menu **Laporan Kehadiran**.

---

## 3. Relasi Data Antar-Entitas (Data Relationships)

```mermaid
erDiagram
    SCHOOLS ||--o{ USERS : "memiliki admin & guru"
    SCHOOLS ||--o{ EXAM_URLS : "memiliki bank soal"
    USERS ||--o{ SUBSCRIPTIONS : "membeli token (user_id)"
    USERS ||--o{ SUBSCRIPTIONS : "menerima assignment (assigned_to_user_id)"
    USERS ||--o{ EXAM_URLS : "membuat soal (user_id)"
    USERS ||--o{ EXAM_TOKENS : "generate token pelanggaran/keluar"
    EXAM_URLS ||--o{ SUBSCRIPTIONS : "dikaitkan ke token (exam_url_id)"
    SUBSCRIPTIONS ||--o{ ACTIVATION_SESSIONS : "dipakai siswa ujian"
    EXAM_URLS ||--o{ ACTIVATION_SESSIONS : "snapshot url tujuan"
    PLAN_OPTIONS ||--o{ SUBSCRIPTIONS : "paket durasi & harga"

    SCHOOLS {
        bigint id PK
        string name
        string npsn
        string city
        string slug
        boolean is_active
    }

    USERS {
        bigint id PK
        bigint school_id FK
        string username
        string full_name
        string role "admin / school / teacher"
        boolean is_school_admin
        string status "active / inactive"
    }

    SUBSCRIPTIONS {
        bigint id PK
        bigint user_id FK "Pembeli (Admin Sekolah atau Guru)"
        bigint assigned_to_user_id FK "Guru Penerima (Nullable)"
        bigint exam_url_id FK "Soal Tertaut (Nullable)"
        string token "Token 32 hex chars"
        timestamp token_expired_at
        enum status "pending, paid, expired, failed, cancelled"
    }

    EXAM_URLS {
        bigint id PK
        bigint user_id FK "Pembuat"
        bigint school_id FK "Sekolah pemilik (Nullable jika guru mandiri)"
        string exam_name
        text url
        boolean is_active
        tinyint max_violations "1, 2, 3 atau null"
    }

    ACTIVATION_SESSIONS {
        bigint id PK
        bigint subscription_id FK
        bigint exam_url_id FK
        string student_name
        string token_used
        enum status "masuk, selesai, kedaluwarsa"
        timestamp activated_at
        timestamp completed_at
    }
```

### Keterkaitan Kunci:
1. **Kepemilikan Token (`subscriptions`):**
   - `user_id`: Akun pembeli (Admin Sekolah).
   - `assigned_to_user_id`: Akun guru anggota sekolah yang diberi hak memanfaatkan token.
   - `exam_url_id`: Soal yang dikunci oleh sekolah (jika ada).
2. **Resolusi URL Ujian Siswa (`ActivationService`):**
   - **Prioritas 1:** Jika `$subscription->exam_url_id` terisi, siswa langsung diarahkan ke soal tersebut.
   - **Prioritas 2:** Jika kosong, sistem mencari `$subscription->assigned_to_user_id` (guru penerima) lalu mengambil soal aktif dari tabel `teacher_settings` milik guru tersebut.
   - **Prioritas 3:** Fallback ke soal aktif milik pembeli token (`subscription->user_id`).
3. **Cakupan Monitoring Sekolah:**
   Data sesi siswa (`activation_sessions`) otomatis masuk ke monitoring sekolah jika:
   - Token dibeli oleh sekolah (`subscription.user.school_id = school_id`), **ATAU**
   - Token diassign ke guru sekolah (`subscription.assignedTo.school_id = school_id`), **ATAU**
   - Ujian menggunakan soal milik Bank Soal Sekolah (`examUrl.school_id = school_id`).

---

## 4. Matriks Fitur & Hak Akses (Feature Matrix)

| Fitur / Modul | Super Admin | Admin Sekolah | Guru Sekolah | Guru Mandiri |
| :--- | :---: | :---: | :---: | :---: |
| **Kelola Master Sekolah** | Ya (Penuh) | Hanya Profil Sendiri | Tidak | Tidak |
| **Kelola Master Paket Langganan** | Ya (Penuh) | Tidak | Tidak | Tidak |
| **Kelola Akun Guru** | Global (Semua User) | Hanya Guru Sekolahnya | Tidak | Tidak |
| **Bank URL Ujian** | Global | Tingkat Sekolah | Milik Sendiri | Milik Sendiri |
| **Beli Token Langganan** | Tidak (Bisa Simulasi) | Ya (Untuk Guru) | Tidak (Dibelikan) | Ya (Untuk Sendiri) |
| **Assign Token ke Guru Lain** | Tidak | Ya (Guru Sekolahnya) | Tidak | Tidak |
| **Pilih / Pasangkan Soal ke Token** | Tidak | Ya (Soal Sekolah) | Ya (Soal Sendiri/Sekolah) | Ya (Soal Sendiri) |
| **Generate Token Pelanggaran / Keluar** | Tidak | Ya (Di Ujian Sekolah) | Ya (Di Ujian Kelasnya) | Ya (Di Ujian Kelasnya) |
| **Monitoring Live Sesi Siswa** | Tidak (Auditor) | Semua Kelas Sekolahnya | Hanya Kelasnya Sendiri | Hanya Kelasnya Sendiri |
| **Paksa Selesai Sesi Siswa** | Tidak | Ya (Siswa Sekolahnya) | Ya (Siswa Kelasnya) | Ya (Siswa Kelasnya) |
| **Export Rekap Kehadiran (CSV)** | Global (Laporan) | Ya (Sekolahnya) | Log Aktivitas Sendiri | Log Aktivitas Sendiri |

---

## 5. Ringkasan Nilai Bisnis bagi Sekolah

1. **Efisiensi Anggaran:** Sekolah tidak perlu meminta setiap guru melakukan klaim pembelian atau reimburse secara manual. Admin sekolah membeli token kelas secara terpusat sesuai jumlah rombel/guru pengawas.
2. **Kemandirian Guru Tetap Terjaga:** Guru tidak kehilangan fleksibilitas; guru yang diassign token tetap dapat menyetel materi ujian sendiri jika sekolah tidak menerapkan soal ujian terpusat.
3. **Disiplin Ujian Keras (Strict Kiosk):** Dengan aturan baru, pelanggaran langsung menuntut verifikasi token pengawas di tempat, dan pelanggaran berulang melebihi toleransi langsung memblokir siswa secara permanen, meminimalisir kecurangan secara signifikan.
4. **Data Terpusat untuk Evaluasi:** Sekolah memiliki rekapitulasi digital yang dapat langsung diekspor ke format Excel/CSV untuk arsip kehadiran dan penilaian resmi sekolah.
