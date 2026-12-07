# TAssist 2.0 - Sistem Informasi Manajemen Bimbingan Tugas Akhir

<p align="center">
  <strong>Platform terpadu multi-peran (Mahasiswa, Dosen Pembimbing, & Admin) untuk mengelola, memantau, dan memverifikasi proses bimbingan Tugas Akhir secara end-to-end.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-11%20(PHP%208.4)-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 11" />
  <img src="https://img.shields.io/badge/Flutter-3.35%20(Dart%203.9)-02569B?style=for-the-badge&logo=flutter&logoColor=white" alt="Flutter" />
  <img src="https://img.shields.io/badge/Auth-Sanctum%20%2B%20Google%20OAuth-0F172A?style=for-the-badge" alt="Auth" />
  <img src="https://img.shields.io/badge/AI-Gemini%20%2F%20Claude%20RAG-2563EB?style=for-the-badge" alt="AI RAG" />
  <img src="https://img.shields.io/badge/CI-Pest%20%2B%20Flutter%20Test-16A34A?style=for-the-badge&logo=githubactions&logoColor=white" alt="CI" />
</p>

---

## Ringkasan Masalah & Solusi

Proses bimbingan Tugas Akhir (TA) sering terhambat oleh komunikasi yang tersebar di banyak kanal, umpan balik revisi dokumen yang tidak terstruktur, sulitnya melacak mahasiswa yang macet (*stalled*), serta dokumentasi berita acara bimbingan yang masih manual.

**TAssist 2.0** (Tugas Akhir Politeknik Negeri Batam) menyelesaikan masalah tersebut dalam satu ekosistem terpusat:
1. **Aplikasi Mobile & Web Client (`Frontend/` — Flutter):** Untuk **Mahasiswa** dan **Dosen** (pencarian & rekomendasi dosen pembimbing, pengajuan bimbingan, penjadwalan sesi, unggah versi dokumen, anotasi PDF interaktif, asisten virtual TA, berita acara, dan notifikasi *real-time*).
2. **REST API & Web Portal (`Backend/` — Laravel 11 + Blade):** Menyediakan API v1 terautentikasi Sanctum untuk klien Flutter serta portal web server-rendered khusus **Admin** dan **Dosen**.

---

## Arsitektur Sistem

### 1. High-Level System Architecture

```mermaid
flowchart TB
    subgraph Clients["Client Layer"]
        Mobile["Flutter App<br/>(Android / iOS / Web)<br/>Mahasiswa & Dosen"]
        WebPortal["Laravel Blade Portal<br/>(Admin & Dosen Web)"]
    end

    subgraph Backend["Backend Layer (Laravel 11 · PHP 8.4)"]
        API["REST API /api/v1<br/>(Sanctum + Rate Limit)"]
        AuthZ["Policies & FormRequests<br/>(RBAC + Ownership)"]
        Core["Domain Services<br/>(Bimbingan, Anotasi, BeritaAcara,<br/>RiskScoring, Recommendation)"]
        Chatbot["Chatbot Pipeline<br/>(Guardrail → Refusal → RAG → LLM)"]
        Queue["Queue Worker & Scheduler<br/>(FCM Push, Risk Snapshot, Nudges)"]
    end

    subgraph Storage["Data & Private Storage"]
        DB[("Relational DB<br/>(SQLite / MySQL / PostgreSQL)")]
        PrivateFS["Private Storage<br/>(Dokumen PDF, Proposal, TTD,<br/>Signed URL TTL 15m)"]
        LocalCache[("Flutter SQLite<br/>(Offline Cache)")]
    end

    subgraph External["External Services"]
        LLM["Gemini / Claude Haiku API"]
        FCM["Firebase Cloud Messaging"]
        OAuth["Google OAuth 2.0"]
    end

    Mobile <-->|"HTTPS JSON + Bearer Token"| API
    Mobile <-->|"Fallback saat offline"| LocalCache
    WebPortal <-->|"Session Auth + Blade"| AuthZ
    API --> AuthZ --> Core
    API --> Chatbot
    Core <--> DB
    Core <--> PrivateFS
    Core --> Queue
    Chatbot -->|"Strategy Driver"| LLM
    Queue --> FCM
    API --> OAuth
```

---

### 2. Pilar Arsitektur & Keputusan Teknis Utama

#### A. Keamanan Dokumen & Otorisasi Berlapis (`SignedUrlService` + `Policies`)
* **Private Storage & Temporary Signed URLs:** File skripsi/TA (`DokumenTA` / `VersiDokumen`), lampiran proposal, dan PDF Berita Acara tidak disimpan di folder publik, melainkan di *private storage*. Ketika klien meminta dokumen via `/api/v1/dokumen/signed-url/{versi_id}`, controller memvalidasi hak akses melalui Laravel Policy (`VersiDokumenPolicy`) sebelum `SignedUrlService` menerbitkan tautan bertanda tangan **HMAC-SHA256** berdurasi **15 menit** (`TTL_MINUTES = 15`).
* **Otorisasi Granular:** Setiap entitas sensitif dilindungi Policy khusus (`BimbinganPolicy`, `AnotasiDokumenPolicy`, `BeritaAcaraPolicy`, `DosenKetersediaanPolicy`, `PermohonanBimbinganPolicy`) sehingga mahasiswa atau dosen tidak bisa mengakses data bimbingan milik pihak lain (anti-IDOR).
* **CI Static Security Gate:** Workflow [`.github/workflows/security-no-shell.yml`](.github/workflows/security-no-shell.yml) memindai `Backend/app/**` pada setiap push/PR dan menggagalkan build jika ditemukan fungsi eksekusi shell berbahaya (`exec`, `shell_exec`, `proc_open`, `system`, `passthru`, `popen`, `pcntl_exec`).

#### B. Anotasi PDF Terjangkar & Siklus Revisi (`AnotasiDokumenController`)
Alih-alih memberikan catatan umum per file, dosen dapat menandai titik spesifik pada halaman PDF (`halaman`, `x`, `y`, `lebar`, `tinggi`, serta `data_coretan` untuk coretan bebas). Mahasiswa dan dosen dapat berbalas komentar dalam bentuk *thread* (`parent_id`) dan melacak penyelesaian tiap poin revisi dari status `open` hingga `resolved`.

#### C. Berita Acara Tamper-Evident & Verifikasi QR (`BeritaAcaraService`)
* **Penomoran Anti-Race Condition:** Nomor surat `BA/TA/{tahun}/{urutan}` dibuat di dalam `DB::transaction` menggunakan *pessimistic row lock* (`lockForUpdate()`) agar tidak terjadi duplikasi nomor saat dua pengajuan dibuat bersamaan.
* **Immutable Snapshot & Hashing Integritas:** Saat draf dibuat, sistem membekukan snapshot JSON (`data_snapshot`) berisi daftar sesi terkonfirmasi, versi dokumen, statistik anotasi, dan progres *checklist* pada rentang periode tertentu. Dokumen PDF dirender dengan **DomPDF** beserta QR Code (`token_verifikasi` 40 karakter) dan dihitung nilai **SHA-256** (`file_hash`).
* **Approval & Re-Hashing:** Saat dosen menyetujui Berita Acara via **PIN** atau **tanda tangan gambar**, PDF dirender ulang dengan metadata persetujuan dan di-hash ulang ke kolom `approved_hash` sehingga modifikasi dokumen setelah disetujui dapat langsung terdeteksi pada halaman verifikasi.

#### D. Mesin Rekomendasi Dosen Pembimbing (`SupervisorRecommendationService`)
Membantu mahasiswa memilih calon dosen pembimbing secara objektif dan transparan (*explainable scoring*):
1. **Hard Filter Kuota:** Dosen dengan `sisa_kuota == 0` atau status nonaktif langsung disaring sebelum pemeringkatan.
2. **TF-IDF + Cosine Similarity:** Judul/topik proposal mahasiswa dan korpus dosen (`bidang_keahlian` dibobotkan 2x, `profil_singkat`, serta riwayat judul TA bimbingan yang sudah selesai) di-tokenisasi dan di-stem menggunakan `StemmerService` berbasis **Sastrawi** (`sastrawi/sastrawi`).
3. **Skor Multi-Kriteria Terkonfigurasi:** Skor akhir menggabungkan kemiripan topik ($\alpha$), ketersediaan sisa kuota ($\beta$), dan rendahnya beban bimbingan aktif ($\gamma$) sesuai konfigurasi dinamis di tabel `rekomendasi_konfigurasi`, lengkap dengan daftar kata kunci yang cocok sebagai penjelasan ke mahasiswa.

#### E. Early Warning Risk Scoring (`RiskScoringService`)
Untuk mencegah mahasiswa terlambat lulus tanpa terdeteksi, `RiskScoringService` menghitung skor risiko **0–100** (`aman` < 40, `perlu_perhatian` 40–69, `berisiko` $\ge$ 70) berdasarkan 6 sinyal berbobot:
1. `hari_sejak_bimbingan_terakhir`
2. `hari_sejak_versi_terakhir`
3. `anotasi_terbuka_lama`
4. `checklist_terlambat`
5. `progres_stagnan`
6. `waktu_terpakai_periode`

Jika periode TA belum diatur pada suatu bimbingan, sinyal `waktu_terpakai_periode` otomatis dikecualikan dan bobot sinyal lainnya di-**renormalisasi** agar skor tetap proporsional 0–100. Perhitungan dijalankan secara terjadwal harian (`risk:score`) dan disimpan sebagai `RisikoSnapshot` untuk grafik tren analitik Admin & Dosen.

#### F. TA Assistant Chatbot: RAG Lokal + Guardrails (`ChatbotService`)

```mermaid
sequenceDiagram
    actor User as Mahasiswa / Dosen
    participant API as ChatbotController
    participant Svc as ChatbotService
    participant Guard as Guardrail & Refusal
    participant RAG as RetrievalService + Sastrawi
    participant Driver as LLM Driver (Gemini / Claude / Fake)
    participant DB as MySQL / PostgreSQL

    User->>API: Kirim pertanyaan (prompt)
    API->>Svc: sendMessage(user, prompt)
    Svc->>DB: Cek daily cost cap (T-35)
    alt Melebihi batas harian
        Svc-->>API: HTTP 503 Circuit Breaker
    end
    Svc->>Guard: detectInjection(prompt)
    alt Terindikasi Prompt Injection
        Svc-->>User: Tolak & log is_refused=true
    end
    Svc->>Guard: checkRefusal(prompt)
    alt Di luar prosedur TA / minta dikerjakan skripsi
        Svc-->>User: Penolakan sopan (8 kategori)
    end
    Svc->>RAG: retrieve(prompt, user)
    RAG-->>Svc: Konteks BasisPengetahuanTA + konteks user
    Svc->>Driver: generateResponse(prompt, sources, last 6 history)
    Driver-->>Svc: Jawaban + token usage
    Svc->>DB: Simpan pesan & sitasi sumber
    Svc-->>User: Jawaban beserta sumber rujukan
```

* **Strategy Pattern untuk LLM:** `ChatbotDriverInterface` memungkinkan pergantian provider LLM (`GeminiChatbotDriver`, `ClaudeHaikuChatbotDriver`, atau `FakeChatbotDriver` untuk *automated testing* tanpa biaya API) hanya melalui konfigurasi environment.
* **Batasan Ketat (Procedural Only):** Asisten hanya menjawab pertanyaan prosedural & jadwal/progres dari konteks tervalidasi, serta menolak permintaan pembuatan konten akademik/skripsi.

#### G. Offline-First Cache Layer pada Flutter (`offline_fetch.dart`)
Pada aplikasi Flutter, pemanggilan data dibungkus oleh helper `fetchWithCache` yang menyimpan payload JSON ke **SQLite lokal** (`OfflineAppCache` & `OfflineAnnotationCache`). Jika terjadi kegagalan jaringan (`SocketException`, `TimeoutException`, `http.ClientException`), aplikasi otomatis menyajikan data *cache* beserta timestamp sinkronisasi terakhir—namun tetap meneruskan error bisnis HTTP (`4xx`/`5xx`) atau sesi kadaluwarsa (`SessionExpiredException`) agar tidak menyembunyikan status autentikasi.

---

## Tampilan Aplikasi (Screenshots)

| Splash & Login | Dashboard Mahasiswa (Pra & Pasca Pembimbing) | Rekomendasi Pembimbing |
| :---: | :---: | :---: |
| <img src="Docs/screenshots/02_login.png" width="220" alt="Login" /> | <img src="Docs/screenshots/04_dashboard_mahasiswa_sudah_dospem.png" width="220" alt="Dashboard Mahasiswa" /> | <img src="Docs/screenshots/09_rekomendasi_dospem.png" width="220" alt="Rekomendasi Dospem" /> |

| Dashboard Dosen | Anotasi Dokumen PDF | Peringatan Dini (Risk Scoring) |
| :---: | :---: | :---: |
| <img src="Docs/screenshots/05_dashboard_dosen.png" width="220" alt="Dashboard Dosen" /> | <img src="Docs/screenshots/07_anotasi_dokumen.png" width="220" alt="Anotasi Dokumen" /> | <img src="Docs/screenshots/08_peringatan_dini.png" width="220" alt="Peringatan Dini" /> |

| Asisten Virtual (RAG Chatbot) | Berita Acara Bimbingan | Dashboard Admin (Mobile View) |
| :---: | :---: | :---: |
| <img src="Docs/screenshots/10_asisten_virtual.png" width="220" alt="Asisten Virtual" /> | <img src="Docs/screenshots/11a_berita_acara_dosen.png" width="220" alt="Berita Acara" /> | <img src="Docs/screenshots/06_dashboard_admin_mobile.png" width="220" alt="Dashboard Admin" /> |

---

## Struktur Repositori

```text
TAssist/
├── .github/workflows/
│   ├── ci.yml                     # CI Pipeline: Laravel 11 + Pest + Vite & Flutter analyze/test
│   └── security-no-shell.yml      # Static scan pemblokir fungsi shell berbahaya di Backend/app
├── Backend/                       # Laravel 11 (PHP 8.4) REST API + Blade Admin/Dosen Portal
│   ├── app/
│   │   ├── Console/Commands/      # risk:score, nudge:idle-supervisions, chatbot purge, meeting reminders
│   │   ├── Http/Controllers/      # Api/* (Mahasiswa, Dosen, Admin) & Web/* (Portal Blade)
│   │   ├── Jobs/                  # SendFcmNotificationJob
│   │   ├── Models/                # 25 Eloquent models
│   │   ├── Policies/              # Authorization policies per domain
│   │   └── Services/              # Chatbot (RAG + Drivers), RiskScoring, Recommendation, BeritaAcara, SignedUrl
│   ├── database/migrations/       # 32 file migrasi skema
│   ├── PerformanceTest/           # Load testing script (Locust: locustfile.py)
│   └── tests/                     # 49 file test suite (Pest / PHPUnit)
├── Frontend/                      # Flutter (Dart ^3.9.2) Cross-Platform App
│   ├── lib/
│   │   ├── core/                  # ApiConfig, ApiClient, OfflineFetch/Cache, FCM, Google Sign-In
│   │   ├── features/              # Auth, Mahasiswa, Dosen, Anotasi, BeritaAcara, Chatbot, Analytics, Notifikasi
│   │   ├── model/                 # Data models
│   │   ├── theme/                 # AppTheme & ThemeController
│   │   └── widgets/               # Reusable UI components & SignaturePad
│   └── test/                      # 16 file widget & unit tests
├── Docs/
│   ├── PRD_TAssist_v2.md          # Product Requirements Document v2.0
│   ├── OPS_BASELINE.md            # Panduan operasi produksi (Queue, Scheduler, Firebase)
│   └── screenshots/               # Dokumentasi visual aplikasi
└── THIRD_PARTY.md                 # Atribusi lisensi pihak ketiga
```

---

## Cara Menjalankan Project

### Prasyarat
* **Backend:** PHP `8.4`, Composer `2.x`, Node.js `20+/24` & npm, SQLite / MySQL / PostgreSQL.
* **Frontend:** Flutter SDK `3.35.3` (Dart SDK `^3.9.2`).

---

### 1. Menjalankan Backend (Laravel 11)

```bash
cd Backend

# 1. Install dependencies PHP & Node
composer install
npm ci

# 2. Siapkan environment & application key
cp .env.example .env
php artisan key:generate

# 3. Buat file database SQLite (jika memakai default SQLite di .env.example) & jalankan migrasi + seeder
# Pada Windows PowerShell: New-Item -ItemType File -Path database/database.sqlite -Force
touch database/database.sqlite
php artisan migrate --seed

# 4. Build aset Vite untuk portal Web Admin & Dosen
npm run build

# 5. Jalankan server lokal
php artisan serve
```

> **Opsional (Layanan Background & AI):**
> * Untuk memproses antrean notifikasi FCM secara lokal, jalankan di terminal terpisah:
>   `php artisan queue:work --tries=3 --timeout=90`
> * Untuk menguji scheduled tasks secara lokal:
>   `php artisan schedule:work`
> * Untuk mengaktifkan Chatbot LLM & Firebase, isi `GEMINI_API_KEY` (atau `CHATBOT_DRIVER=fake` untuk mode simulasi) serta `FIREBASE_CREDENTIALS` & `FIREBASE_PROJECT_ID` pada `Backend/.env`.

---

### 2. Menjalankan Frontend (Flutter)

```bash
cd Frontend

# 1. Unduh dependencies Flutter
flutter pub get

# 2. Jalankan aplikasi (otomatis mengarah ke 10.0.2.2:8000 di emulator Android atau 127.0.0.1:8000 di Web)
flutter run

# Atau tentukan URL server secara eksplisit (mis. untuk device fisik di jaringan Wi-Fi yang sama):
flutter run --dart-define=API_URL=http://192.168.1.10:8000
```

---

### 3. Menjalankan Pengujian & Quality Checks

#### Backend Tests (Pest / PHPUnit)
```bash
cd Backend
php artisan test
```

#### Frontend Static Analysis & Tests (Flutter)
```bash
cd Frontend
flutter analyze --no-fatal-infos --no-fatal-warnings
flutter test
```

#### Performance / Load Testing (Locust — Opsional)
```bash
cd Backend/PerformanceTest
pip install locust
locust -f locustfile.py --host=http://127.0.0.1:8000
```

---

## CI/CD & Operasional

Setiap *push* dan *pull request* ke `main` otomatis diverifikasi oleh GitHub Actions:
1. **[`.github/workflows/ci.yml`](.github/workflows/ci.yml):** Menjalankan `composer install`, `npm run build`, dan seluruh `php artisan test` pada PHP 8.4; serta `flutter analyze` dan `flutter test` pada Flutter 3.35.3.
2. **[`.github/workflows/security-no-shell.yml`](.github/workflows/security-no-shell.yml):** Menjamin tidak ada pemanggilan fungsi eksekusi shell di `Backend/app/**`.

---

## Referensi Dokumentasi Internal
* [Third-Party Notices](THIRD_PARTY.md)
