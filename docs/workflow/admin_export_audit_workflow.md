# Sentosaku Academy — Workflow Admin Export and Audit

## 1. Tujuan modul

- Mendefinisikan workflow admin untuk request export data dan pembacaan audit log secara implementatif, aman, dan mudah diturunkan ke backlog engineering.
- Memastikan setiap request export dapat ditelusuri dari actor, alasan, parameter, proses generate, hingga file hasil unduh.
- Menetapkan guardrail untuk export sensitif agar hanya dapat diakses oleh role yang berwenang.
- Menjamin audit log cukup kaya untuk investigasi operasional, keamanan, dan kepatuhan internal.

## 2. Scope MVP

- Request export data dari admin panel.
- Generate file export secara async untuk dataset yang besar.
- Download file export yang masih berlaku.
- List riwayat request export milik actor dan riwayat export global untuk role tertentu.
- Halaman audit log viewing dengan search, filter, dan detail event.
- Pencatatan aksi sensitif admin dan tracing terhadap target yang terdampak.
- Retention dasar dan kontrol akses file export.
- Tidak mencakup approval berlapis, scheduled export, atau integrasi SIEM eksternal pada tahap MVP.

## 3. Role dan permission terkait

### Superadmin

- Dapat membuat request export untuk seluruh tipe data yang didukung.
- Dapat melihat seluruh audit log dan detail event lengkap.
- Dapat mengunduh export sensitif sesuai policy internal.
- Dapat menelusuri aksi sensitif lintas modul untuk kebutuhan investigasi.

### Admin operasional

- Dapat membuat request export non-sensitif sesuai scope modul yang dimiliki.
- Dapat melihat audit log operasional sesuai izin yang diberikan.
- Tidak boleh mengakses export sensitif tanpa permission eksplisit.
- Tidak boleh melihat detail audit yang mengandung data rahasia di luar kewenangannya.

### Permission minimum yang disarankan

- `exports.request`
- `exports.read`
- `exports.download`
- `exports.read_all`
- `exports.download_sensitive`
- `audit_logs.read`
- `audit_logs.read_sensitive`
- `audit_logs.trace_sensitive_actions`
- `users.read`
- `payments.read`
- `attempts.read`
- `reports.read`

### Aturan akses penting

- Setiap endpoint export dan audit wajib memeriksa autentikasi admin dan permission per aksi.
- Export sensitif wajib dibatasi berdasarkan role dan permission backend, bukan hanya visibilitas tombol.
- Actor hanya boleh melihat request export miliknya sendiri kecuali memiliki `exports.read_all`.
- Audit log append-only dan tidak boleh dapat diubah oleh admin operasional.

## 4. Jenis data export yang didukung

### Export minimum MVP

- Export user list dengan field operasional yang diizinkan.
- Export payment list untuk kebutuhan rekonsiliasi operasional.
- Export attempt, result, atau report summary untuk monitoring hasil.
- Export audit log ringkas untuk investigasi internal terbatas.

### Format file yang disarankan

- `CSV` untuk kebutuhan analisis cepat dan interoperabilitas.
- `XLSX` opsional jika kebutuhan bisnis memang mengharuskan format spreadsheet kaya kolom.
- `JSON` tidak perlu menjadi format default admin panel kecuali ada use case integrasi internal yang jelas.

### Klasifikasi sensitivitas

- `LOW`: data agregat atau data operasional tanpa informasi sensitif tinggi.
- `MEDIUM`: data user atau transaksi dengan identitas dasar terbatas.
- `HIGH`: data yang memuat PII sensitif, histori audit rinci, atau gabungan data yang berisiko tinggi bila bocor.

### Aturan penting

- Setiap tipe export harus memiliki definisi kolom whitelist yang eksplisit.
- Export sensitif tidak boleh memakai selector kolom bebas pada MVP.
- Data yang tidak diperlukan untuk use case operasional harus dikeluarkan dari file export.

## 5. Workflow request export data

### Tujuan

- Memberikan jalur request export yang konsisten, tercatat, dan dapat ditelusuri end-to-end.

### Flow utama

1. Admin membuka modul export dari halaman modul terkait atau pusat export admin.
2. Sistem memverifikasi permission `exports.request` serta permission modul asal data.
3. Admin memilih tipe export, filter, rentang waktu, dan parameter yang diizinkan.
4. Jika export tergolong sensitif, sistem memverifikasi permission tambahan atau menolak request.
5. Sistem meminta alasan export untuk data medium atau high sensitivity.
6. Sistem memvalidasi parameter request, batas ukuran data, dan cakupan akses actor.
7. Sistem menyimpan record export request dengan status awal `REQUESTED`.
8. Sistem membuat audit log bahwa actor meminta export tertentu dengan parameter yang relevan.
9. Sistem mengantrekan job generate file jika request valid.
10. Sistem menampilkan status request dan referensi `export_request_id`.

### Data minimum pada request export

- `export_request_id`
- actor id dan role actor
- tipe export
- klasifikasi sensitivitas
- parameter filter yang disanitasi
- alasan export jika diwajibkan
- requested at
- status request
- estimasi jumlah data opsional

### Validasi minimum

- Filter tanggal wajib masuk akal dan tidak melebihi batas maksimum MVP.
- Scope data actor tidak boleh melampaui permission modul sumber.
- Export high sensitivity wajib ditolak bila actor tidak memiliki izin khusus.
- Request duplikat dengan parameter identik dalam waktu sangat dekat dapat dibatasi untuk mencegah abuse.

## 6. Workflow generate dan download export

### Tujuan

- Menghasilkan file export secara aman, efisien, dan tetap dapat diaudit hingga proses download.

### Flow generate

1. Worker atau backend job mengambil request dengan status `REQUESTED` atau `QUEUED`.
2. Sistem menandai status menjadi `PROCESSING`.
3. Sistem mengambil data berdasarkan snapshot query atau parameter request yang tersimpan.
4. Sistem menerapkan whitelist kolom, masking, dan sanitasi sesuai klasifikasi data.
5. Sistem menghasilkan file export dan menyimpan metadata file, checksum opsional, serta ukuran file.
6. Sistem mengubah status menjadi `COMPLETED` jika berhasil atau `FAILED` jika proses gagal.
7. Sistem membuat audit log untuk hasil generate, termasuk error ringkas bila gagal.

### Flow download

1. Admin membuka daftar request export atau detail request tertentu.
2. Sistem memverifikasi permission `exports.download` dan kepemilikan request bila berlaku.
3. Jika file termasuk sensitif, sistem memverifikasi `exports.download_sensitive`.
4. Sistem memeriksa status request, masa berlaku file, dan apakah file sudah dihapus oleh retention policy.
5. Sistem menghasilkan URL download aman yang time-bound atau mengalirkan file melalui endpoint terproteksi.
6. Sistem mencatat audit log download yang memuat actor, file, dan timestamp.

### Aturan implementasi

- Export besar sebaiknya diproses async, bukan sinkron dari request HTTP utama.
- File hasil export tidak boleh disimpan di lokasi publik tanpa kontrol akses.
- URL download sebaiknya bertanda tangan dan memiliki masa berlaku singkat.
- Download harus tercatat terpisah dari request export, karena request dan akses file adalah dua aksi berbeda.

## 7. Workflow audit log viewing

### Tujuan

- Memungkinkan admin berwenang meninjau jejak aktivitas admin dan sistem secara cepat untuk kebutuhan operasional dan investigasi.

### Flow utama

1. Admin membuka modul audit log.
2. Sistem memverifikasi permission `audit_logs.read`.
3. Sistem menampilkan list audit log dengan filter default dan pagination.
4. Admin melakukan search berdasarkan actor, action, target, modul, rentang waktu, atau reference id.
5. Sistem menampilkan hasil yang terurut jelas dan deterministic.
6. Admin membuka detail event untuk melihat metadata, before, after, dan konteks lain bila relevan.

### Filter minimum MVP

- actor id atau email admin
- action atau event type
- target type dan target id
- modul sumber
- rentang waktu
- status hasil aksi
- reference id seperti `export_request_id`, `payment_id`, atau `user_id`

### Aturan tampilan

- List audit log harus cukup ringkas untuk investigasi cepat.
- Detail audit log harus menampilkan payload yang sudah disanitasi jika ada data sensitif.
- Event sensitif hanya boleh tampil penuh untuk role yang memiliki `audit_logs.read_sensitive`.

## 8. Workflow sensitive action tracing

### Tujuan

- Menelusuri siapa melakukan aksi sensitif, terhadap target apa, kapan dilakukan, dan perubahan apa yang terjadi.

### Aksi sensitif minimum yang perlu dapat ditelusuri

- request export high sensitivity
- download export sensitif
- perubahan role admin
- reset password admin internal
- manual mark as paid atau adjustment finansial sensitif
- koreksi result atau perubahan status kritikal
- akses audit log sensitif

### Flow tracing

1. Admin berwenang membuka detail target atau halaman investigasi audit.
2. Sistem memverifikasi permission `audit_logs.trace_sensitive_actions`.
3. Admin memfilter berdasarkan target, actor, atau reference case.
4. Sistem menampilkan urutan event terkait secara kronologis.
5. Sistem menautkan event lintas modul dengan reference id yang sama bila tersedia.
6. Sistem menampilkan before dan after untuk perubahan state yang relevan.

### Aturan penting

- Setiap export request harus dapat ditelusuri dari actor hingga file yang diunduh atau gagal dibuat.
- Aksi sensitif harus memiliki target yang jelas, atau minimal `target_type` dan `target_id` bernilai null secara eksplisit bila memang tidak ada target tunggal.
- Before dan after wajib disimpan untuk perubahan state, role, status, atau konfigurasi penting.

## 9. Retention dan keamanan file export

### Prinsip utama

- File export adalah artefak sementara, bukan sumber data permanen.
- Retention harus lebih pendek untuk file sensitif.
- Penghapusan file tidak boleh menghapus jejak audit request dan download-nya.

### Policy MVP yang disarankan

- File export non-sensitif disimpan maksimal 7 hari.
- File export sensitif disimpan maksimal 1 sampai 3 hari sesuai kebijakan internal.
- Metadata request export dan audit log disimpan lebih lama sesuai kebutuhan investigasi dan kepatuhan.

### Kontrol keamanan minimum

- Simpan file pada storage privat.
- Gunakan nama file atau object key yang tidak mudah ditebak.
- Terapkan signed URL atau gated download endpoint.
- Hindari menaruh data rahasia di nama file.
- Log akses download tanpa mencatat isi file.
- Jika memungkinkan, terapkan enkripsi at rest sesuai kapabilitas storage.

## 10. Audit log wajib dan struktur minimum

### Prinsip

- Semua request export, generate, download, dan aksi sensitif admin wajib menghasilkan audit log.
- Audit log harus cukup kaya untuk forensik tetapi tetap disanitasi dari data yang tidak perlu.
- Audit log sebaiknya immutable atau append-only.

### Event minimum yang wajib diaudit

- request export dibuat
- request export ditolak
- generate export dimulai
- generate export berhasil
- generate export gagal
- file export diunduh
- file export kedaluwarsa atau dibersihkan retention job
- audit log sensitif dibuka
- perubahan role, status, atau aksi admin sensitif lain dari modul terkait

### Struktur minimum audit log

- `audit_log_id`
- timestamp
- actor type dan `actor_id`
- actor role
- action
- module
- target type dan `target_id`
- reference id atau correlation id
- result atau outcome
- before
- after
- metadata ringkas yang disanitasi
- ip address opsional jika tersedia
- user agent opsional jika tersedia

### Aturan before/after

- Wajib untuk perubahan data atau status yang relevan.
- Boleh `null` untuk event baca atau download yang tidak mengubah state.
- Jika payload besar, simpan ringkasan terstruktur, bukan dump mentah yang berlebihan.

## 11. Status dan enum export/audit event

### Status export request yang disarankan

- `REQUESTED`
- `QUEUED`
- `PROCESSING`
- `COMPLETED`
- `FAILED`
- `EXPIRED`
- `DELETED`
- `REJECTED`

### Enum jenis export yang disarankan

- `USERS_EXPORT`
- `PAYMENTS_EXPORT`
- `ATTEMPTS_EXPORT`
- `RESULTS_EXPORT`
- `REPORTS_EXPORT`
- `AUDIT_LOGS_EXPORT`

### Enum audit action minimum yang disarankan

- `EXPORT_REQUEST_CREATED`
- `EXPORT_REQUEST_REJECTED`
- `EXPORT_JOB_STARTED`
- `EXPORT_JOB_COMPLETED`
- `EXPORT_JOB_FAILED`
- `EXPORT_FILE_DOWNLOADED`
- `EXPORT_FILE_EXPIRED`
- `EXPORT_FILE_DELETED`
- `AUDIT_LOG_VIEWED`
- `SENSITIVE_ACTION_TRACED`

### Enum outcome minimum

- `SUCCESS`
- `FAILED`
- `DENIED`
- `PARTIAL`

## 12. Edge cases dan validasi

- Request export dengan rentang tanggal terlalu besar harus ditolak atau dipaksa dipersempit.
- Export yang menghasilkan nol data tetap dapat selesai dengan file kosong yang valid atau respons empty yang konsisten.
- Jika actor kehilangan permission setelah request dibuat tetapi sebelum download, akses download harus mengikuti permission terbaru dan dapat ditolak.
- File yang sudah expired tidak boleh dapat diunduh walau metadata request masih ada.
- Job generate yang gagal harus menyimpan ringkasan penyebab tanpa membocorkan detail internal yang sensitif.
- Request export sensitif dari role tidak berwenang harus tercatat sebagai `DENIED`.
- Download berulang terhadap file yang sama tetap harus dicatat per kejadian.
- Retention job yang menghapus file harus tidak menghapus audit trail dan metadata inti request.
- Event audit dengan target terhapus tetap harus dapat dibaca melalui snapshot metadata minimum.

## 13. Checklist implementasi

- Buat tabel atau model `export_requests` dengan status, actor, parameter, sensitivitas, dan metadata file.
- Definisikan permission backend untuk request, read, download, dan export sensitif.
- Terapkan whitelist kolom per jenis export.
- Implementasikan generate export secara async untuk dataset besar.
- Simpan file export pada storage privat dengan akses time-bound.
- Catat audit log untuk request, generate, download, denial, dan cleanup retention.
- Pastikan audit log memuat actor, action, target, serta before/after bila relevan.
- Tambahkan search, filter, pagination, dan detail view pada halaman audit log.
- Batasi akses penuh audit log sensitif hanya untuk role yang berwenang.
- Tambahkan retention job untuk membersihkan file export tanpa menghapus jejak audit.
- Uji kasus sukses, gagal, denied, expired, dan permission change setelah request dibuat.

## 14. Kesimpulan

- Modul admin export dan audit pada MVP harus berfokus pada traceability, pembatasan akses, dan jejak investigasi yang konsisten.
- Setiap request export wajib dapat ditelusuri dari actor, alasan, parameter, proses generate, hingga download atau penghapusan file.
- Export sensitif harus dibatasi ketat per role dan permission backend.
- Audit log harus selalu menangkap actor, action, target, serta before dan after ketika perubahan state memang terjadi.
