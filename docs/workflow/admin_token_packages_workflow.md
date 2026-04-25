# Sentosaku Academy — Workflow Admin Token Packages

## 1. Tujuan modul

- Mendefinisikan workflow admin untuk pengelolaan `token package` secara implementatif, aman, dan konsisten dengan kebutuhan operasional Sentosaku Academy.
- Menjadi acuan backend, frontend, product, QA, dan ops dalam membangun lifecycle package dari pembuatan sampai penghentian penjualan.
- Menjaga agar perubahan package, terutama harga dan status jual, tidak merusak makna historis payment, order, dan transaksi token yang sudah terjadi.
- Memastikan semua perubahan package yang berdampak bisnis memiliki jejak audit yang jelas dan dapat ditelusuri.

## 2. Scope MVP

- List token package di admin panel.
- Search, filter, dan sorting dasar package.
- Create package baru.
- Edit metadata package yang masih diizinkan.
- Activate, deactivate, dan archive package.
- Menentukan harga aktif package untuk pembelian baru.
- Menjaga snapshot historis agar payment lama tetap merepresentasikan kondisi saat transaksi dibuat.
- Audit log untuk seluruh aksi sensitif dan perubahan penting.

## 3. Role dan permission terkait

### Superadmin

- Dapat melihat seluruh package termasuk yang nonaktif atau archived.
- Dapat membuat package baru.
- Dapat mengubah data package dan harga aktif sesuai policy.
- Dapat melakukan activate, deactivate, dan archive package.
- Dapat melihat audit log penuh termasuk before dan after.

### Admin operasional

- Dapat melihat list dan detail package sesuai permission.
- Dapat melakukan search dan filter untuk kebutuhan operasional.
- Dapat mengubah field non-sensitif bila bisnis mengizinkan.
- Tidak boleh mengubah harga, status jual, atau archive package tanpa permission eksplisit.

### Permission minimum yang disarankan

- `token_packages.read`
- `token_packages.read_detail`
- `token_packages.create`
- `token_packages.update`
- `token_packages.price_update`
- `token_packages.status_update`
- `token_packages.archive`
- `audit_logs.read`

### Aturan akses

- Semua endpoint admin token packages wajib memeriksa autentikasi admin dan permission per aksi.
- Permission harga dan status harus dipisah dari permission edit umum karena berdampak langsung pada pembelian baru.
- Archive package sebaiknya dibatasi minimal ke superadmin.

## 4. Struktur data token package minimum

### Field minimum entitas package

- `package_id`
- `code` unik dan stabil
- `name`
- `description` opsional
- `token_amount`
- `price_amount`
- `price_currency`
- `status`
- `is_active_for_purchase`
- `display_order` opsional
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`

### Data snapshot yang disarankan pada transaksi pembelian

- `package_id`
- `package_code`
- `package_name_snapshot`
- `token_amount_snapshot`
- `price_amount_snapshot`
- `currency_snapshot`

### Prinsip struktur data

- `package_id` dan `code` harus stabil walau nama package berubah.
- Payment atau order harus menyimpan snapshot package saat checkout, bukan hanya join ke data package aktif.
- Perubahan harga package hanya berlaku untuk pembelian baru dan tidak boleh menulis ulang arti nominal pada payment historis.

## 5. Workflow list, search, filter package

### Tujuan

- Memudahkan admin menemukan package yang relevan dan memahami status jualnya secara cepat.

### Filter minimum MVP

- keyword: `package_id`, `code`, `name`
- status package
- aktif untuk pembelian atau tidak
- rentang tanggal dibuat
- rentang tanggal update

### Flow

1. Admin membuka modul token packages.
2. Sistem memverifikasi permission `token_packages.read`.
3. Sistem memuat list package dengan sorting default terbaru diupdate atau sesuai `display_order` yang relevan.
4. Admin memasukkan keyword atau memilih filter.
5. Sistem memvalidasi parameter query dan menjalankan pencarian terindeks.
6. Sistem menampilkan hasil list beserta status package, harga aktif, token amount, dan metadata pagination.
7. Admin dapat membuka detail package untuk tindakan lanjutan.

### Aturan implementasi

- Search harus mendukung exact match untuk `package_id` dan `code`, serta partial match untuk `name`.
- Empty state harus jelas dan tidak dianggap error.
- Pagination dan sorting wajib deterministic.

## 6. Workflow create package

### Tujuan

- Menambahkan package baru yang siap dipublikasikan tanpa mengganggu package lama.

### Flow

1. Admin membuka form create package.
2. Sistem memverifikasi permission `token_packages.create`.
3. Admin mengisi data minimum: `code`, `name`, `token_amount`, `price_amount`, `price_currency`, dan status awal.
4. Sistem memvalidasi keunikan `code`, nilai numerik, dan enum status.
5. Sistem menyimpan package baru.
6. Sistem membuat audit log create beserta actor dan payload before atau after yang relevan.
7. Sistem menampilkan package baru pada list dan detail.

### Aturan implementasi

- `code` harus unik, human-readable, dan tidak berubah sembarangan setelah dipakai transaksi.
- `token_amount` harus bilangan positif.
- `price_amount` harus non-negatif sesuai rule bisnis; jika free package tidak diizinkan maka nilai harus lebih dari nol.
- Status awal yang aman untuk MVP adalah `DRAFT` atau `INACTIVE` sampai admin mengaktifkan penjualan.

## 7. Workflow edit package

### Tujuan

- Memungkinkan admin memperbarui metadata package tanpa merusak histori transaksi yang sudah ada.

### Flow

1. Admin membuka detail package.
2. Sistem memverifikasi permission `token_packages.update`.
3. Admin mengubah field yang diizinkan seperti `name`, `description`, `display_order`, atau metadata lain.
4. Jika perubahan menyentuh harga, sistem juga memverifikasi permission `token_packages.price_update`.
5. Sistem memvalidasi field yang berubah dan memeriksa rule transisi yang berlaku.
6. Sistem menyimpan perubahan package.
7. Sistem membuat audit log lengkap dengan before dan after.
8. Sistem menampilkan detail package versi terbaru.

### Aturan implementasi

- Edit package tidak boleh mengubah snapshot package pada order atau payment yang sudah tercipta.
- Jika bisnis ingin mengubah `token_amount` untuk penjualan baru, perubahan hanya berlaku untuk pembelian berikutnya dan histori lama tetap memakai snapshot lama.
- Jika perubahan dianggap terlalu besar secara bisnis, lebih aman membuat package baru daripada menimpa package lama.

## 8. Workflow activate/deactivate/archive package

### Tujuan

- Mengontrol apakah package dapat dijual, disembunyikan, atau dihentikan dari penggunaan baru.

### Flow activate

1. Admin membuka detail package.
2. Sistem memverifikasi permission `token_packages.status_update`.
3. Admin memilih aksi activate.
4. Sistem memeriksa bahwa data package valid untuk dijual, termasuk harga dan token amount.
5. Sistem mengubah status ke state aktif jual.
6. Sistem membuat audit log perubahan status.

### Flow deactivate

1. Admin memilih aksi deactivate pada package aktif.
2. Sistem memverifikasi permission `token_packages.status_update`.
3. Sistem meminta alasan perubahan bila kebijakan mengharuskan.
4. Sistem mengubah package agar tidak aktif untuk pembelian baru.
5. Sistem membuat audit log perubahan status.

### Flow archive

1. Admin memilih aksi archive pada package yang sudah tidak dipakai.
2. Sistem memverifikasi permission `token_packages.archive`.
3. Sistem memastikan package tidak perlu tampil pada katalog aktif.
4. Sistem menandai package sebagai archived secara soft state, bukan hard delete.
5. Sistem membuat audit log archive.

### Aturan wajib

- Package `inactive` tidak boleh dapat dibeli untuk transaksi baru.
- Package `archived` tidak boleh muncul pada katalog pembelian normal, tetapi tetap dapat dibaca pada histori admin dan relasi transaksi lama.
- Hard delete tidak disarankan untuk package yang pernah dipakai transaksi.

## 9. Workflow pricing and historical safety

### Prinsip utama

- Perubahan harga hanya berlaku untuk pembelian baru.
- Perubahan harga tidak boleh menulis ulang makna historis payment, order, invoice, atau transaksi token yang sudah terbentuk.
- Snapshot harga pada checkout harus menjadi source of truth untuk histori transaksi.

### Flow perubahan harga

1. Admin membuka detail package.
2. Sistem memverifikasi permission `token_packages.price_update`.
3. Admin memasukkan harga baru dan alasan perubahan jika diwajibkan SOP.
4. Sistem memvalidasi nominal dan currency.
5. Sistem menyimpan harga aktif baru pada package untuk transaksi berikutnya.
6. Sistem tidak memperbarui `price_amount_snapshot` pada order atau payment lama.
7. Sistem membuat audit log perubahan harga dengan before dan after.

### Guardrail implementasi

- Payment yang sudah dibuat harus tetap menampilkan nominal snapshot saat payment dibuat, walau harga package saat ini sudah berubah.
- Rekonsiliasi payment historis tidak boleh melakukan join yang menampilkan harga package terbaru sebagai pengganti nilai lama.
- Jika diperlukan perubahan harga ekstrem atau bundling baru, lebih aman membuat package baru agar analitik dan histori tetap bersih.

## 10. Audit log wajib

### Prinsip

- Semua perubahan penting pada package wajib diaudit.
- Audit log harus append-only dan dapat dibaca untuk investigasi operasional.
- Audit log minimum harus menyimpan actor, target, waktu, aksi, reason jika ada, serta before dan after untuk field sensitif.

### Aksi minimum yang wajib diaudit

- create package
- edit metadata package
- perubahan harga
- perubahan `token_amount` bila diizinkan
- activate package
- deactivate package
- archive package

### Field audit yang disarankan

- `audit_log_id`
- `actor_user_id`
- `target_type = token_package`
- `target_id`
- `action`
- `reason` opsional tapi wajib untuk aksi sensitif sesuai policy
- `before_payload`
- `after_payload`
- `created_at`

## 11. Status dan enum package

### Enum minimum yang disarankan

- `DRAFT`
- `ACTIVE`
- `INACTIVE`
- `ARCHIVED`

### Makna status

- `DRAFT`: package belum siap dijual dan tidak muncul di katalog pembelian.
- `ACTIVE`: package aktif dan boleh dibeli jika seluruh syarat jual terpenuhi.
- `INACTIVE`: package dihentikan dari pembelian baru tetapi histori lama tetap valid.
- `ARCHIVED`: package disimpan untuk histori dan admin reference, tidak untuk penjualan baru.

### Aturan transisi minimum

- `DRAFT` dapat menjadi `ACTIVE` atau `INACTIVE`.
- `ACTIVE` dapat menjadi `INACTIVE`.
- `INACTIVE` dapat kembali menjadi `ACTIVE` bila masih relevan.
- `INACTIVE` atau `DRAFT` dapat menjadi `ARCHIVED`.
- `ARCHIVED` sebaiknya tidak kembali ke `ACTIVE` pada MVP kecuali ada kebutuhan bisnis yang benar-benar jelas.

## 12. Edge cases dan validasi

- Tolak create atau update jika `code` duplikat.
- Tolak harga negatif atau `token_amount` nol atau negatif.
- Tolak activate jika field wajib belum lengkap.
- Tolak deactivate atau archive bila request status transisinya tidak valid.
- Pastikan package yang sedang `INACTIVE` atau `ARCHIVED` tidak dapat dipilih saat checkout baru.
- Jika ada payment pending yang terbentuk sebelum package dinonaktifkan, payment tersebut tetap harus diproses berdasarkan snapshot transaksi yang sudah ada.
- Jika admin mengubah nama package, histori payment lama tetap mengacu ke snapshot nama saat transaksi bila snapshot tersebut disimpan.
- Jika dua admin mengedit package yang sama, gunakan optimistic locking atau pemeriksaan `updated_at` untuk mencegah overwrite diam-diam.

## 13. Checklist implementasi

- Sediakan tabel atau entitas `token_packages` dengan field minimum yang stabil.
- Simpan snapshot package pada order atau payment saat checkout.
- Pisahkan permission read, update umum, update harga, update status, dan archive.
- Implementasikan list, search, filter, pagination, dan sorting yang deterministic.
- Implementasikan create package dengan validasi keunikan `code`.
- Implementasikan edit package tanpa mengubah histori transaksi lama.
- Implementasikan activate, deactivate, dan archive dengan rule transisi eksplisit.
- Pastikan package `INACTIVE` tidak dapat dibeli untuk transaksi baru.
- Pastikan perubahan harga tidak mengubah nominal historis payment yang sudah ada.
- Tambahkan audit log wajib untuk semua aksi sensitif.
- Tambahkan test untuk status transition, historical snapshot, dan guardrail harga.

## 14. Kesimpulan

- Modul admin token packages pada MVP harus fokus pada kontrol lifecycle package, keamanan perubahan harga, dan keterbacaan status jual.
- Integritas historis adalah prinsip utama: package boleh berubah untuk masa depan, tetapi arti transaksi lama tidak boleh berubah.
- Dengan snapshot transaksi yang benar, status package yang eksplisit, dan audit log yang lengkap, modul ini dapat dioperasikan dengan aman dan siap diturunkan ke backlog implementasi.
