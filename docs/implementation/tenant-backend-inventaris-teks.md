# Inventaris Teks & Temuan Audit — Pendamping Spec TBU

> **Tanggal audit:** 2027-01-01
> **Status:** 📋 Dokumen pendamping [tenant-backend-generalisasi.md](tenant-backend-generalisasi.md). Isinya bukti dan bahan kerja — **bukan** rencana.
> **Metode:** pembacaan kode (`grep`/`Select-String`) atas `app/`, `resources/js/`, `config/`, `routes/`, `tests/`. Angka adalah hitungan kasar saat audit dan dapat berubah setelah pekerjaan dimulai.

---

## 1. Angka Dasar

| Ukuran | Nilai | Sumber |
| --- | --- | --- |
| Berkas kamus (`lang/`) | **0** (folder belum ada) | `Test-Path lang` |
| Panggilan `__()` di `app/` | **122** di 37 berkas | grep `__\(` |
| Panggilan `__()` di `resources/js` | **0** | grep `__\(` |
| Halaman tenant backend | **13** berkas Vue (12 modul) | `resources/js/pages/admin/**` |
| Komponen shell tenant | `AdminLayout.vue`, `Sidebar.vue`, `TopNavbar.vue`, `UserMenuPanel.vue` | `resources/js/{layouts,components}` |
| Halaman publik | 4 template + `company-profile.vue` + 3 halaman invoice | `resources/js/pages/public/**` |
| Halaman panel platform | 5 berkas Vue | `resources/js/pages/platform/**` |
| Kelas notifikasi | 4 | `app/Notifications/**` |
| Test yang memuat string Indonesia | **34 dari 112** berkas (±985 kecocokan, termasuk komentar) | grep |
| `APP_LOCALE` (`.env`) | `en` | `.env` |
| `config('tenancy.defaults.locale')` | `id` | `config/tenancy.php` |
| Key `teams.settings` yang benar-benar dipakai | 2 (`public_template`, `google_analytics_id`) | grep `->setting(` |

---

## 2. Konflik Default Bahasa

Tiga sumber ini saling bertentangan hari ini:

| Sumber | Nilai | Akibat |
| --- | --- | --- |
| `APP_LOCALE` (`.env`) / `config('app.php')` | `en` | `translatedFormat()` menghasilkan nama bulan Inggris, pesan validasi/auth framework berbahasa Inggris |
| `config('tenancy.defaults.locale')` | `id` | Tidak ada pembaca — nilai ini mati |
| Teks di template & `__()` | Indonesia | `__('kalimat Indonesia')` mengembalikan key apa adanya karena kamus tidak ada |

Contoh nyata: `SubscriptionPaymentReminder` menulis `__('Jatuh tempo: :date', [...->translatedFormat('j F Y')])` → kalimat Indonesia dengan nama bulan Inggris. Pesan `validation.required` dari framework tampil Inggris di form berbahasa Indonesia.

---

## 3. Permukaan A — Shell Tenant

| Berkas | Baris | Temuan |
| --- | --- | --- |
| `resources/js/components/Sidebar.vue` | ±520 | 12 item menu, seluruhnya literal Indonesia: Dashboard, Proyek, Leads / CRM, Profil Perusahaan, Portofolio, Konten Medsos, Keuangan, Invoice, Log Aktivitas, Tim, Pengaturan, Paket saya. Brand header literal "Alfatech Office" / "PT Alfatech Digital Solutions"; judul status "OPERATIONAL PORTAL"; tombol "Mode Gelap/Terang"; `lockTitle()` membuat kalimat ("Akses dibatasi untuk role {label}", "Belum termasuk paket {nama}…") |
| `resources/js/components/TopNavbar.vue` | ±430 | Daftar modul **versi kedua** untuk quick-nav (`modules`): label berbeda dari sidebar ("Kelola Tim" vs "Tim"), ditambah "WhatsApp" dan "Profil Saya" yang tidak ada di sidebar; placeholder "Cari menu atau modul…", aria-label "Buka Menu"/"Ubah tema", tombol "Tambah Cepat" |
| `resources/js/layouts/AdminLayout.vue` | ±95 | `MODULE_NAMES` = daftar label modul **versi ketiga** (prefix URL → label) + fallback `segment.replaceAll('-', ' ')` |
| `resources/js/components/UserMenuPanel.vue` | ±120 | Item menu pengguna literal Indonesia |

**Kesimpulan:** label modul didefinisikan di **tiga** tempat yang sudah berbeda isi (TBU-02). Ini sumber kebenaran yang harus disatukan sebelum menerjemahkan apa pun.

---

## 4. Permukaan B — 13 Halaman Modul Tenant (`resources/js/pages/admin/**`)

| Berkas | Ukuran | Kosakata/teks khas software house |
| --- | ---: | --- |
| `dashboard/Index.vue` | 54 KB | "Pipeline Leads & CRM", "Win Rate Closing", "Estimasi Profit Bersih", "Beban Operasional", "Proyek Aktif", "Rata-rata Progress", tabel proyek (Progress/Deadline/Status), "Buka CRM", kartu onboarding Langkah 1–3, banner GA, "Unduh Laporan" (CSV bulanan), pemilih bulan |
| `projects/Index.vue` | 51 KB | Judul & kolom proyek, "Klien", "Nilai Proyek", "Teknologi", status `lead/negotiation/deal/development/review/completed/cancelled`, modal CRUD |
| `leads/Index.vue` | 46 KB | "Leads / CRM", "Prospek", "Potensi", "Estimasi Nilai", "PIC", "Follow Up", "Konversi ke Proyek" + konfirmasi |
| `settings/Index.vue` | 34 KB | Kartu "Akun", "Sistem" (stack: database/cache/queue/session/mail/Laravel/PHP), "Template halaman publik", "Google Analytics" + panduan Measurement ID; belum ada kartu bahasa atau jenis usaha |
| `customer-invoices/Index.vue` | 34 KB | Invoice pelanggan, status `draft/open/paid/void/refunded`, aksi issue/pay/mark-paid/cancel/refund, `Intl` sendiri dengan `id-ID`/`IDR` |
| `company-profile/Edit.vue` | 33 KB | "Layanan" (`services`), "Produk" (`products`), "FAQ", "Tentang", "Sosial Media", tombol "Buka Website Publik" |
| `content/Index.vue` | 31 KB | "Konten Medsos", platform Instagram/Facebook/TikTok/LinkedIn, status ide/draft/review/approved/scheduled/published, penjadwalan |
| `finance/Index.vue` | 30 KB | "Keuangan", kategori "Pendapatan Proyek", "Pengeluaran Proyek", "Pengeluaran Perusahaan", "Modal", "Lainnya" |
| `portfolio/Index.vue` | 24 KB | "Portofolio", "Klien", "Kategori", "Teknologi", unggah gambar, `published`/`featured` |
| `team/Index.vue` | 17 KB | "Tim", peran Owner/Admin/Member, undangan, kuota seat |
| `settings/Billing.vue` | 19 KB | "Paket saya", fitur paket (label dari `Feature::label()`), pemakaian kuota, `Intl` `id-ID`/`IDR` |
| `settings/WhatsApp.vue` | 15 KB | Kredensial WhatsApp Business, status koneksi |
| `activity-logs/Index.vue` | 8,6 KB | "Log Aktivitas", kalimat aksi dari `activity_logs.action` (contoh: "Menambahkan proyek") |

Catatan: **tidak ada satu pun** panggilan `__()`/`t()` di berkas-berkas ini.

---

## 5. Permukaan C — Halaman Publik (`resources/js/pages/public/**`)

| Berkas | Ukuran | Temuan |
| --- | ---: | --- |
| `templates/Klasik.vue` | 58 KB | Bagian "Layanan", "Produk", "Portofolio", "Tentang", "FAQ", form kontak, CTA WhatsApp; meta dari `PublicPageSeo` |
| `templates/Netral.vue` | 31 KB | Sama, tata letak netral |
| `templates/Modern.vue` | 24 KB | Sama |
| `templates/Editorial.vue` | 23 KB | Sama |
| `company-profile.vue` | 4,7 KB | Pemilih template + listener klik tautan kontak (analytics) |
| `invoice.vue` / `invoice-status.vue` / `invoice-receipt.vue` | 12,5 / 11,8 / 8 KB | Halaman pembayaran publik: tombol "Bayar", status, tanda terima; `Intl id-ID`/`IDR` |

Sumber teks bersama: `app/Support/PublicPageSeo.php` (meta default "Profil :name: layanan, portofolio, dan formulir kontak.") dan `app/Support/PublicSitemap.php`.

---

## 6. Permukaan D — Email, Notifikasi, Bot WhatsApp

| Berkas | Panggilan `__()` | Catatan |
| --- | ---: | --- |
| `app/Notifications/Payment/CustomerInvoiceReminder.php` | 8 | `translatedFormat('j F Y')` + kalimat Indonesia |
| `app/Notifications/Billing/SubscriptionPaymentReminder.php` | 8 | Sama; menyebut "langganan", "masa tenggang", "kebijakan retensi" |
| `app/Notifications/Teams/ContactMessageReceived.php` | 6 | Pesan kontak dari halaman publik |
| `app/Notifications/Teams/TeamInvitation.php` | 4 | Undangan + tautan terima/tolak |
| `app/Support/WhatsApp/WhatsAppBot.php` | – (literal, bukan `__()`) | "Halo! Terima kasih sudah menghubungi %s. Saya asisten otomatis. Boleh tahu nama Anda?", "Nama perusahaan Anda?", "Apa yang bisa kami bantu?", menyimpan `potential_project` |
| `app/Support/Payment/CustomerInvoiceReminder.php` | 1 | Job pengingat |

Tidak ada `HasLocalePreference` di `User`; notifikasi queued dirender memakai `app.locale` (saat ini `en`).

---

## 7. Permukaan E — Panel Platform (`resources/js/pages/platform/**`)

| Berkas | Ukuran | Temuan |
| --- | ---: | --- |
| `tenants/Index.vue` | 34 KB | Daftar tenant, aksi buat/hapus/suspend, status halaman publik, `Intl id-ID` |
| `tenants/Billing.vue` | 20 KB | Tagihan satu tenant + add-on |
| `landing/Edit.vue` | 18 KB | Editor konten landing (satu bahasa) |
| `plans/Index.vue` | 1,7 KB | Katalog paket (nama & harga tidak diterjemahkan) |
| `auth/Login.vue` | 4 KB | Login operator |
| `layouts/PlatformLayout.vue`, `components/platform/PlanCard.vue` | 4,2 KB / 8 KB | Kerangka & kartu paket |

Pesan controller platform: `PlatformTenantController.php` (9 `__()`), `Platform\TenantBillingController.php` (3), `Platform\PlanController.php` (1), `Platform\LandingController.php` (1).

---

## 8. Permukaan F — Landing & Harga (Data)

- Sumber: `App\Support\PlatformLanding::DEFAULTS` (satu struktur: `brand`, `hero`, `about`, `features[]`, `faq[]`, …) dibaca/ditulis lewat `PlatformSetting::key='landing'`.
- Semua teks Indonesia dan **disimpan sebagai satu JSON** — tidak ada dimensi bahasa.
- Dipakai `HomeController` dan `pages/platform/landing/Edit.vue`; harga/nama paket berasal dari tabel `plans` (tidak diterjemahkan).
- Konsekuensi: dua bahasa butuh perubahan bentuk data (lihat spec §5.9), bukan sekadar terjemahan berkas.

---

## 9. Tabel Padanan Label

### 9.1 Label status enum (PHP) vs badge (JS) — **sudah menyimpang**

| Enum | Nilai | `label()` sekarang | Badge di `formatters.ts` | Netral EN | Netral ID |
| --- | --- | --- | --- | --- | --- |
| `ProjectStatus` | `lead` | Lead | Lead / Inkuiri | Inquiry | Inquiry |
| `ProjectStatus` | `negotiation` | Negosiasi | Negosiasi | Negotiation | Negosiasi |
| `ProjectStatus` | `deal` | Deal | Deal Baru | Won | Deal |
| `ProjectStatus` | `development` | Pengembangan | Pengembangan | In progress | Dikerjakan |
| `ProjectStatus` | `review` | Review | Review / UAT | Review | Peninjauan |
| `ProjectStatus` | `completed` | Selesai | Selesai | Done | Selesai |
| `ProjectStatus` | `cancelled` | Dibatalkan | Batal | Cancelled | Dibatalkan |
| `LeadStatus` | `new` | Baru | Prospek Baru | New | Baru |
| `LeadStatus` | `contacted` | Dihubungi | Dihubungi | Contacted | Dihubungi |
| `LeadStatus` | `follow_up` | Follow Up | Follow Up | Follow up | Tindak lanjut |
| `LeadStatus` | `meeting` | Meeting | Jadwal Pertemuan | Meeting | Pertemuan |
| `LeadStatus` | `proposal` | Proposal | Proposal | Proposal | Proposal |
| `LeadStatus` | `negotiation` | Negosiasi | Negosiasi | Negotiation | Negosiasi |
| `LeadStatus` | `won` | Menang | Deal / Menang | Won | Berhasil |
| `LeadStatus` | `lost` | Gagal | Gagal / Batal | Lost | Tidak jadi |
| `ContentStatus` | `idea` | Ide | Ide | Idea | Ide |
| `ContentStatus` | `draft` | Draft | Draft | Draft | Draft |
| `ContentStatus` | `review` | Review | Review | Review | Review |
| `ContentStatus` | `approved` | Disetujui | Disetujui | Approved | Disetujui |
| `ContentStatus` | `scheduled` | Terjadwal | Dijadwalkan | Scheduled | Terjadwal |
| `ContentStatus` | `published` | Terbit | Tayang | Published | Terbit |
| `TaskStatus` | `todo` | To Do | – | To do | Belum dikerjakan |
| `TaskStatus` | `in_progress` | Dikerjakan | – | In progress | Dikerjakan |
| `TaskStatus` | `review` | Review | – | Review | Review |
| `TaskStatus` | `done` | Selesai | – | Done | Selesai |
| `CustomerInvoiceStatus` | `draft/open/paid/void/refunded` | Draft, Belum dibayar, Lunas, Dibatalkan, Dikembalikan | idem + `open` "Belum dibayar" | Draft, Unpaid, Paid, Void, Refunded | Draft, Belum dibayar, Lunas, Dibatalkan, Dikembalikan |
| `TransactionCategory` | `project_income` | Pendapatan Proyek | – | Job income | Pendapatan Pekerjaan |
| `TransactionCategory` | `project_expense` | Pengeluaran Proyek | – | Job expense | Pengeluaran Pekerjaan |
| `TransactionCategory` | `company_expense` | Pengeluaran Perusahaan | – | Business expense | Pengeluaran Usaha |
| `TransactionCategory` | `capital` | Modal | – | Capital | Modal |
| `TransactionCategory` | `other` | Lainnya | – | Other | Lainnya |

Perbedaan yang ditandai di atas adalah alasan D8 (hapus peta label di `formatters.ts`) harus masuk Tahap D, bukan ditunda.

### 9.2 Label fitur (`Feature::label()`)

24 case, campur bahasa: `CMS (Profil & Portofolio)`, `Template Siap Pakai`, `Subdomain (segera hadir)`, `SEO Dasar`, `Google Analytics`, `Upload Gambar & File`, `Form Kontak Umum`, `Custom Domain`, `WhatsApp Bot`, `Payment Gateway`, `Form Builder`, `Email Automation`, `Google Sheet Sync`, `Lead Management`, `Manajemen Proyek`, `Manajemen Tugas`, `Content Planner`, `Keuangan`, `SEO Lanjutan`, `Content AI`, `Automation Lanjutan`, `Role Management`.

Semuanya tampil di halaman "Paket saya" dan panel platform → ikut kamus; nama fitur yang memuat istilah modul sebaiknya memakai `terms` (`Manajemen Proyek` → *Project management* / mengikuti slot `project`).

### 9.3 Label peran & template

| Sumber | Nilai sekarang | Usulan |
| --- | --- | --- |
| `TeamRole::label()` | `ucfirst($value)` → Owner / Admin / Member | ID: Pemilik / Admin / Anggota; EN tetap (OQ-TBU-07) |
| `PublicTemplate` | Klasik, Modern, Editorial, Netral + deskripsi Indonesia | Nama template pertahankan (nama diri); deskripsi masuk kamus |
| `BillingInterval` | Bulanan / Tahunan | kamus |
| `SubscriptionStatus` | Masa uji coba, Aktif, Menunggak, Dibatalkan, Kedaluwarsa | kamus |
| `InvoiceStatus`, `PaymentStatus` | Belum dibayar, Lunas, Dibatalkan, Menunggu pembayaran, Gagal, Kedaluwarsa, Dikembalikan | kamus |
| `ActivityAction` / `ActivityEntityType` | "Menambahkan proyek" (kalimat disimpan di `activity_logs.action`) | Simpan kalimat jadi **key Inggris** saat menulis, terjemahkan saat render; data lama berbahasa Indonesia tetap ditampilkan apa adanya |

Catatan penting untuk `activity_logs.action`: kalimatnya **disimpan** di database, jadi perubahan copy tidak mengubah baris lama. Keputusan yang disarankan: tulis key Inggris untuk entri baru dan render lewat kamus; entri lama (Indonesia) tampil apa adanya tanpa error (fallback key).

### 9.4 Peta kosakata internal ↔ slot tampilan

Salinan kerja dari [spec §5.11](tenant-backend-generalisasi.md#511-peta-kosakata-nama-internal-vs-label-tampilan). Nama internal **tidak berubah**; label datang dari `terms[slot]`.

| Slot | Nama internal (tetap) | Tabel | Route | `general` / `software_house` / `school` |
| --- | --- | --- | --- | --- |
| `project` | `Project` | `projects` | `/{team}/projects` | Work / Projects / Programs |
| `lead` | `Lead` | `leads` | `/{team}/leads` | Inquiries / Leads / Admissions |
| `content` | `ContentItem` | `content_items` | `/{team}/contents` | Content / Social Content / Announcements |
| `finance` | `Transaction` | `transactions` | `/{team}/transactions` | Finance / Finance / Finance |
| `invoice` | `CustomerInvoice` | `customer_invoices` | `/{team}/customer-invoices` | Invoices / Invoices / Invoices |
| `portfolio` | `PortfolioItem` | `portfolio_items` | `/{team}/portfolio` | Showcase / Portfolio / Gallery |
| `profile` | `CompanyProfile` | `company_profiles` | `/{team}/company-profile` | Business Profile / Company Profile / School Profile |
| `task` | `Task` | `tasks` | `/{team}/tasks` | Tasks / Tasks / Tasks |

Nilai tersimpan yang **tidak boleh ikut berubah** (kontrak data, bukan copy): `tenant_addons.feature` (`project_management`, `lead_management`), `activity_logs.entity_type` (`project`, `lead`, …), nilai enum di kolom (`development`, `review`, `project_income`, …).

Catatan istilah: `general` memakai **"Work"** untuk `project`, bukan "Jobs" — di repo Laravel, `jobs` berarti antrean (`jobs` table, `app/Jobs`), jadi label "Jobs" akan menyesatkan developer.

---

## 10. Panggilan `__()` per Berkas (37 berkas, 122 panggilan)

| Berkas | Jumlah | Isi khas |
| --- | ---: | --- |
| `app/Http/Controllers/CustomerInvoiceController.php` | 12 | pesan flash status invoice |
| `app/Http/Controllers/LeadController.php` | 10 | flash lead + deskripsi proyek hasil konversi ("Proyek hasil konversi dari pipeline leads CRM…") |
| `app/Http/Controllers/PlatformTenantController.php` | 9 | aksi operator |
| `app/Notifications/Payment/CustomerInvoiceReminder.php` | 8 | email pengingat |
| `app/Notifications/Billing/SubscriptionPaymentReminder.php` | 8 | email dunning |
| `app/Http/Controllers/TenantTeamController.php` | 7 | anggota & undangan |
| `app/Notifications/Teams/ContactMessageReceived.php` | 6 | email pesan kontak |
| `app/Rules/ValidTeamInvitation.php` | 4 | validasi |
| `app/Notifications/Teams/TeamInvitation.php` | 4 | email undangan |
| `app/Rules/GoogleAnalyticsMeasurementId.php` | 4 | pesan panduan ID |
| `app/Http/Controllers/{Task,Settings,WhatsAppSettings,Transaction,PortfolioItem,ContentItem,Project}Controller.php` | 3 masing-masing | flash & validasi |
| `app/Http/Controllers/Teams/TeamInvitationController.php`, `Platform/TenantBillingController.php`, `Actions/Fortify/CreateNewUser.php` | 3 masing-masing | |
| Sisanya (21 berkas) | 1–2 | `PublicPageSeo`, `EnsureTeamMembership`, `Rules/*`, controller platform & settings |

Semua key berbentuk **kalimat Indonesia lengkap** (contoh: `'Template halaman publik diperbarui.'`). Saat migrasi, key berubah menjadi kalimat Inggris dan terjemahannya pindah ke `lang/id.json`; nilai Indonesia sekarang dipindahkan, bukan ditulis ulang bila sudah bagus.

---

## 11. Test yang Akan Terdampak

- 34 dari 112 berkas test memuat string Indonesia (±985 kecocokan, termasuk komentar).
- Berkas dengan kepadatan tertinggi (perlu dicek satu per satu saat tahap D/E): `DashboardTest`, `SettingsOverviewTest`, `GoogleAnalyticsTest`, `BasicPlanJourneyTest`, `Domain/*` (Lead/Project/Transaction/Content/CustomerInvoice), `Payment/*`, `Billing/*`, `Teams/*`, `Public/*`.
- Pola yang perlu diganti: `assertSee('Proyek')`, `->assertInertia(fn ($page) => $page->where('statusLabel', 'Selesai'))`, dan sejenisnya → gunakan `__('…')` atau nilai kamus agar test tidak pecah lagi saat copy berubah.

---

## 12. Catatan untuk Implementasi

1. **Jangan mulai dari halaman.** Mulai dari registry menu (§5.5 spec) dan kamus — kalau tidak, label modul akan tersebar lebih jauh lagi.
2. `current_team.settings` **tidak boleh** dikirim ke frontend (sudah ada testnya di GA). Preferensi tampilan lewat prop `prefs`.
3. `formatters.ts` sudah memuat komentar SSR-safe (ADR-19 nomor lama). Setiap fungsi baru wajib menerima `locale`/`timeZone` eksplisit.
4. Halaman publik tidak punya pengguna → locale hanya dari tenant; jangan membaca cookie pengunjung.
5. `PlatformLanding::DEFAULTS` adalah data, bukan copy bebas: ubah bersama seeder dan test `PlatformLandingSeederTest`.

---

## 13. Permukaan G — Halaman Auth & Guest (tambahan 2027-01-01)

Belum tercatat di §3–§8 karena sebelumnya dianggap "di luar backend tenant". Padahal sejak registrasi self-service aktif, halaman ini adalah pintu masuk calon tenant dan ikut menentukan bahasa pertama yang dilihat pengguna.

| Berkas | Ukuran | Temuan |
| --- | ---: | --- |
| `resources/js/pages/Welcome.vue` | 24,6 KB | Landing publik: teks berasal dari `landing` (data, §8) + teks tetap di komponen; belum ada switcher bahasa |
| `resources/js/pages/auth/Login.vue` | 4,2 KB | Copy literal Indonesia; belum ada switcher |
| `resources/js/pages/auth/Register.vue` | 5,0 KB | Form daftar self-service + field nama tim; **tempat yang tepat untuk field "jenis usaha"** (TBU-PDR-07) |
| `resources/js/pages/auth/ForgotPassword.vue` | 2,0 KB | |
| `resources/js/pages/auth/ResetPassword.vue` | 2,9 KB | |
| `resources/js/pages/auth/ConfirmPassword.vue` | 2,1 KB | |
| `resources/js/pages/auth/TwoFactorChallenge.vue` | 4,9 KB | |
| `resources/js/pages/auth/VerifyEmail.vue` | 1,3 KB | |
| `resources/js/pages/platform/auth/Login.vue` | 4,0 KB | Login operator platform |
| `resources/js/layouts/auth/{AuthCardLayout,AuthSplitLayout,AuthSimpleLayout}.vue` | ±1,5 KB masing-masing | Kerangka halaman auth |

Catatan tambahan:

- Pesan framework (validasi, reset password, verifikasi email, pagination) datang dari `vendor/laravel/framework/.../lang/en` karena `lang/` belum ada → bahasa Inggris di tengah UI Indonesia. Lihat §2.
- `Register.vue` sudah memuat konteks undangan (`TeamInvitation`); field "jenis usaha" harus tetap opsional dan tidak mengganggu alur undangan.
- `resources/js/components/Sidebar.vue` baris ±228–246 masih memuat brand hardcoded: `"Alfatech Office"`, `"PT Alfatech Digital Solutions"`, `"OPERATIONAL PORTAL"`. Nama produk seharusnya dari config/`app-config.ts`, nama tenant dari `currentTeam.name`.
- `resources/js/app-config.ts` memakai `VITE_APP_NAME || 'Alfatech Office'` untuk `<title>`; setelah TBU, judul halaman mengikuti kamus (`pageTitle('Dashboard')`), bukan nama produk saja.
- `pages/auth/*` masuk Tahap E7 di spec; switcher guest di Tahap B7.
