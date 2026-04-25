# Sentosaku Academy — Workflow Admin Payments

## 1. Tujuan modul

- Mendefinisikan alur kerja modul admin payments Sentosaku Academy secara implementatif, aman, dan mudah diturunkan ke backlog engineering.
- Menjadi acuan tunggal untuk pengelolaan daftar payment, detail payment, callback gateway, dan tindakan manual terbatas di panel admin.
- Menjaga integritas status payment, mutasi token, dan histori transaksi agar tidak bergantung pada proses manual yang tidak terkontrol.
- Memastikan semua tindakan sensitif pada area finansial memiliki audit trail yang jelas.

## 2. Scope MVP

- List payment di admin panel.
- Search dan filter payment.
- Lihat detail payment.
- Lihat histori callback atau webhook payment.
- Verifikasi hasil callback secara aman dan idempotent.
- Manual mark as paid hanya untuk superadmin.
- Pencatatan token credit hanya melalui transaction record yang terkontrol.
- Audit log untuk semua aksi sensitif.
- Refund atau adjustment hanya pada policy dasar MVP, bukan workflow finansial kompleks.

## 3. Role dan permission terkait

### Superadmin

- Dapat melihat seluruh payment dan detailnya.
- Dapat melihat callback history, audit log payment, dan token effect.
- Dapat melakukan `manual mark as paid`.
- Dapat melihat dan menindaklanjuti kasus mismatch atau callback failure sesuai SOP internal.

### Admin operasional

- Dapat melihat list payment dan detail payment sesuai kebutuhan operasional.
- Dapat melakukan search, filter, dan review histori callback.
- Tidak boleh melakukan `manual mark as paid`.
- Tidak boleh melakukan mutasi token langsung dari modul payment.

### Permission minimum yang disarankan

- `payments.read`
- `payments.detail.read`
- `payments.callback_history.read`
- `payments.manual_mark_paid`
- `audit_logs.read`
- `token_transactions.read`

### Aturan akses

- Semua endpoint admin payments wajib memeriksa autentikasi admin.
- `payments.manual_mark_paid` hanya boleh dimiliki superadmin.
- Data sensitif seperti external reference, callback payload mentah, dan alasan tindakan manual hanya boleh diakses role yang relevan.

## 4. Data payment yang ditampilkan

### Kolom minimum pada list payment

- `payment_id`
- `order_id`
- `user_id`
- nama user
- email user
- package atau produk yang dibeli
- nominal tagihan
- nominal dibayar jika tersedia
- payment method atau channel
- payment gateway provider
- external reference atau transaction reference
- status payment
- status callback terakhir bila ada
- waktu dibuat
- waktu update terakhir

### Data minimum pada detail payment

- seluruh data pada list
- snapshot item transaksi saat checkout
- invoice number atau reference internal
- expiry time pembayaran jika ada
- paid at
- callback history
- signature verification result terakhir
- token transaction yang terkait
- actor dan reason bila pernah ada tindakan manual
- audit log terkait payment tersebut

### Prinsip implementasi data

- Detail payment harus menampilkan snapshot transaksi saat order dibuat, bukan hasil join yang mudah berubah di masa depan.
- Payment yang sukses harus memiliki keterkaitan jelas dengan order internal dan token transaction terkait.
- Jangan menampilkan data finansial dengan asumsi inferensi manual; semua status harus berasal dari source of truth backend.

## 5. Workflow list, search, filter payment

### Tujuan

- Memungkinkan admin menemukan payment tertentu dengan cepat untuk kebutuhan verifikasi operasional dan investigasi.

### Filter minimum MVP

- status payment
- tanggal dibuat
- tanggal dibayar
- payment gateway atau channel
- keyword: payment id, order id, email, nama user, external reference
- status callback terakhir jika tersedia

### Flow

1. Admin membuka modul payments.
2. Sistem memuat daftar payment dengan sorting default terbaru terlebih dahulu.
3. Admin memasukkan keyword atau memilih filter.
4. Sistem memvalidasi parameter filter dan menjalankan query terindeks.
5. Sistem menampilkan hasil list payment beserta metadata pagination.
6. Admin membuka salah satu payment untuk melihat detail.

### Aturan implementasi

- Search harus mendukung exact match untuk id/reference dan partial match untuk nama/email.
- Filter tanggal harus eksplisit menggunakan timezone sistem yang konsisten.
- Query list tidak boleh menghitung token balance secara real-time bila tidak diperlukan.
- Untuk dataset besar, pagination wajib dan export tidak menjadi bagian inti workflow ini kecuali sudah ada modul terpisah.

## 6. Workflow detail payment

### Tujuan

- Memberikan konteks penuh atas satu payment agar admin dapat melakukan review tanpa harus menebak relasi data.

### Flow

1. Admin memilih satu payment dari daftar.
2. Sistem memuat data payment utama.
3. Sistem memuat relasi penting: user, order snapshot, callback history, token transaction, dan audit log terkait.
4. Sistem menampilkan status payment saat ini secara eksplisit.
5. Jika payment pernah diproses manual, sistem menampilkan actor, reason, dan timestamp.

### Komponen tampilan minimum

- ringkasan payment
- identitas user
- item transaksi atau package yang dibeli
- nominal dan channel pembayaran
- histori status payment
- histori callback
- token effect atau keterangan belum ada token credit
- audit log tindakan sensitif

### Aturan penting

- Token credit tidak boleh disimpulkan hanya dari status `PAID`; harus ada relasi ke transaction record yang terkontrol.
- Jika status `PAID` tetapi token transaction tidak ada, payment harus ditandai sebagai anomali operasional.
- Payload callback mentah dapat disimpan untuk forensik, tetapi tampilan admin harus dibatasi dan disanitasi bila diperlukan.

## 7. Workflow callback verification

### Tujuan

- Memastikan callback atau webhook dari payment gateway diproses aman, sah, dan tidak menggandakan efek finansial.

### Flow utama

1. Payment gateway mengirim callback ke endpoint backend.
2. Sistem memverifikasi signature, source, dan field wajib payload.
3. Sistem mencocokkan external reference dengan payment internal.
4. Sistem memeriksa apakah event callback sudah pernah diproses.
5. Jika event baru dan valid, sistem memetakan status gateway ke status internal.
6. Sistem menjalankan update payment di dalam transaksi database.
7. Jika status akhir adalah sukses, sistem membuat token credit melalui transaction record yang terkontrol.
8. Sistem menyimpan callback history, hasil verifikasi, dan audit/event log teknis.
9. Sistem mengembalikan response sukses ke gateway tanpa melakukan proses duplikat.

### Aturan wajib

- Callback harus idempotent.
- Signature verification wajib sebelum mempercayai payload.
- Event callback yang sama tidak boleh membuat token credit dua kali.
- Token credit harus terjadi melalui controlled transaction records, misalnya `token_transactions`, bukan update saldo langsung tanpa ledger.
- Proses update payment dan pembuatan token transaction harus berada dalam boundary transaksi yang konsisten.

### Strategi idempotency yang disarankan

- Simpan `provider_event_id` atau fingerprint callback unik.
- Terapkan unique constraint pada event callback yang telah diproses.
- Saat payment sudah berstatus final dan efek token sudah tercatat, callback ulang hanya menambah histori observasi tanpa mutasi baru.
- Gunakan status transisi yang eksplisit agar callback terlambat tidak menurunkan status final yang sudah benar.

### Validasi minimum

- signature valid
- provider dikenali
- payment ditemukan
- nominal cocok jika aturan gateway memungkinkan pembandingan ketat
- currency cocok bila digunakan
- status transisi valid
- token transaction belum pernah dibuat untuk efek sukses yang sama

## 8. Workflow manual mark as paid by superadmin only

### Tujuan

- Menyediakan jalur koreksi operasional yang sangat terbatas ketika callback gagal, provider bermasalah, atau ada bukti pembayaran yang sah di luar proses otomatis.

### Prinsip utama

- `manual mark as paid` hanya boleh dilakukan oleh superadmin.
- Aksi ini adalah aksi sensitif dan wajib memiliki alasan.
- Aksi ini tidak boleh menjadi jalur default operasional harian.

### Flow

1. Superadmin membuka detail payment.
2. Sistem memeriksa permission `payments.manual_mark_paid`.
3. Superadmin menekan aksi `manual mark as paid`.
4. Sistem menampilkan form konfirmasi yang mewajibkan alasan dan referensi kasus atau tiket jika ada.
5. Sistem memeriksa bahwa payment belum berada pada final state yang konflik.
6. Sistem menjalankan transaksi database untuk memperbarui status payment.
7. Jika token credit belum pernah dibuat, sistem membuat token transaction yang terkontrol.
8. Sistem menyimpan audit log lengkap beserta actor dan reason.
9. Sistem menampilkan hasil tindakan dan histori perubahan status.

### Guardrail implementasi

- Tombol aksi hanya muncul untuk superadmin.
- Reason wajib diisi dan tidak boleh berupa placeholder kosong.
- Sistem harus menolak aksi jika payment sudah `PAID` dan token transaction sudah ada, agar tidak terjadi duplikasi.
- Jika payment sudah memiliki status final lain seperti `REFUNDED`, `CANCELLED`, atau `FAILED`, aksi harus mengikuti rule transisi yang eksplisit dan sebaiknya ditolak pada MVP kecuali ada SOP khusus.
- Token credit akibat tindakan manual tetap harus melalui controlled transaction records.

## 9. Workflow refund/adjustment policy MVP

### Prinsip MVP

- MVP belum perlu menyediakan workflow refund otomatis penuh di admin panel.
- Jika refund terjadi di sisi provider atau keputusan bisnis, perubahan harus dicatat sebagai status payment dan/atau adjustment terkontrol sesuai SOP.
- Tidak boleh ada perubahan saldo token langsung tanpa transaction record.

### Aturan minimum

- Jika payment sudah `PAID` lalu perlu dikoreksi, evaluasi apakah token sudah dipakai user.
- Jika token perlu ditarik kembali, lakukan melalui transaction record adjustment terkontrol, bukan edit saldo langsung.
- Aksi refund atau adjustment sensitif harus dibatasi minimal ke superadmin atau role yang disetujui SOP bisnis.
- Semua tindakan refund, reversal, atau adjustment harus menyimpan actor, reason, referensi kasus, dan before/after state.

### Batasan MVP

- Tidak ada partial refund kompleks.
- Tidak ada approval workflow berlapis di sistem, meskipun SOP bisnis dapat mewajibkan approval di luar aplikasi.
- Tidak ada otomatisasi rekonsiliasi multi-step di tahap MVP.

## 10. Audit log wajib

### Prinsip

- Semua aksi sensitif di modul payment wajib menghasilkan audit log.
- Audit log harus cukup rinci untuk investigasi operasional dan keamanan.
- Audit log sebaiknya append-only dan tidak mudah dimodifikasi oleh admin biasa.

### Aksi minimum yang wajib diaudit

- perubahan status payment
- callback verification result yang mengubah state
- `manual mark as paid`
- pembuatan token credit dari payment sukses
- refund atau adjustment manual
- akses atau tindakan sensitif pada payment bermasalah jika dibutuhkan oleh SOP

### Field audit minimum

- `actor_id`
- `actor_role`
- `action`
- `entity_type`
- `entity_id`
- `before_data`
- `after_data`
- `reason` untuk aksi manual sensitif
- `reference_id` atau nomor tiket jika ada
- `ip_address` bila tersedia
- `user_agent` bila tersedia
- `created_at`

### Ketentuan wajib

- Semua sensitive actions harus diaudit dengan actor dan reason.
- Untuk callback otomatis tanpa actor manusia, sistem dapat memakai actor sistem seperti `system` atau service identity yang konsisten.
- Audit log payment harus mudah ditelusuri dari halaman detail payment.

## 11. Status dan enum payment

### Status payment yang disarankan

- `PENDING`
- `WAITING_PAYMENT`
- `PAID`
- `FAILED`
- `EXPIRED`
- `CANCELLED`
- `REFUNDED`

### Status callback internal yang disarankan

- `RECEIVED`
- `VERIFIED`
- `REJECTED`
- `DUPLICATE`
- `PROCESSED`
- `PROCESSING_FAILED`

### Aturan transisi umum

- `PENDING` atau `WAITING_PAYMENT` dapat berpindah ke `PAID`, `FAILED`, `EXPIRED`, atau `CANCELLED`.
- `PAID` tidak boleh kembali ke status non-final tanpa policy koreksi yang eksplisit.
- `REFUNDED` hanya boleh di-set melalui proses terkontrol sesuai SOP.
- Enum backend dan frontend harus konsisten agar tampilan admin tidak salah interpretasi.

## 12. Edge cases dan validasi

- Callback valid datang lebih dari satu kali: sistem harus idempotent dan tidak menggandakan token credit.
- Callback datang setelah payment sudah ditandai final: sistem hanya mencatat histori jika tidak ada mutasi yang perlu dilakukan.
- Callback dengan signature invalid: tolak dan simpan log teknis seperlunya.
- Payment berstatus `PAID` tetapi token transaction tidak ditemukan: tandai sebagai anomali dan jangan membuat asumsi tanpa investigasi.
- Manual mark as paid diminta admin operasional: sistem harus menolak karena hanya superadmin yang boleh.
- Nominal callback tidak cocok dengan nominal order: tandai mismatch dan jangan auto-credit sampai rule bisnis terpenuhi.
- Payment lama menerima callback terlambat setelah `EXPIRED`: transisi status harus mengikuti rule provider dan policy internal yang eksplisit.
- Double click atau retry pada aksi manual: lindungi dengan transaksi, lock yang relevan, atau pengecekan idempotensi aksi.
- Reason kosong pada aksi manual sensitif: validasi harus gagal.
- External reference tidak ditemukan: jangan membuat payment baru dari callback tanpa konteks order yang sah.

## 13. Checklist implementasi

- [ ] Modul admin payments memiliki halaman list dengan pagination.
- [ ] Search mendukung payment id, order id, email, nama user, dan external reference.
- [ ] Filter status, tanggal, channel, dan provider tersedia.
- [ ] Halaman detail payment menampilkan user, snapshot order, callback history, token effect, dan audit log.
- [ ] Callback endpoint memverifikasi signature dan source payload.
- [ ] Callback processing bersifat idempotent.
- [ ] Mapping status provider ke enum internal terdokumentasi jelas.
- [ ] Update payment dan pembuatan token transaction dijalankan dalam transaksi yang konsisten.
- [ ] Token credit hanya dibuat melalui controlled transaction records.
- [ ] Tidak ada update saldo token langsung tanpa ledger atau transaction record.
- [ ] `manual mark as paid` hanya tersedia untuk superadmin.
- [ ] `manual mark as paid` mewajibkan reason dan mencatat actor.
- [ ] Semua aksi sensitif payment menghasilkan audit log lengkap.
- [ ] Payment anomali seperti `PAID` tanpa token transaction dapat diidentifikasi dari admin panel atau monitoring.
- [ ] Enum status payment dan callback konsisten antara backend dan frontend.

## 14. Kesimpulan

- Modul admin payments MVP harus berfokus pada review payment yang jelas, callback yang aman, dan mutasi token yang terkontrol.
- `manual mark as paid` wajib dibatasi hanya untuk superadmin dan selalu membutuhkan actor serta reason yang terdokumentasi.
- Callback payment harus idempotent agar status dan token credit tidak terduplikasi.
- Integritas finansial dijaga dengan audit log lengkap dan token credit yang hanya berjalan melalui controlled transaction records.