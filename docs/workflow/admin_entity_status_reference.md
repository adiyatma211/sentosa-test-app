# Sentosaku Academy — Admin Entity Status Reference

## 1. Tujuan dokumen

- Menjadi referensi tunggal untuk standar status lintas entitas admin di Sentosaku Academy.
- Menjaga implementasi backend, frontend, QA, dan ops tetap konsisten saat membaca, menulis, dan menampilkan status.
- Mengurangi ambiguitas nama status, enum, label UI, dan aturan transisi.
- Melindungi data historis agar status final tidak berubah sembarangan dan tidak merusak audit trail.

## 2. Prinsip standar status dan enum

- Nama status harus eksplisit, stabil, dan tidak bergantung pada label UI.
- Enum backend disarankan memakai huruf besar dengan separator underscore, misalnya `PENDING_REVIEW`.
- Satu entitas sebaiknya memiliki satu field status utama yang menjadi source of truth.
- Jika diperlukan, state turunan seperti `is_active`, `publish_state`, atau `callback_status` harus dipisah dari status utama dan tidak menimpa arti status utama.
- Status final harus dilindungi oleh rule transisi yang eksplisit dan audit log wajib.
- Hindari enum generik seperti `DONE`, `OK`, atau `OPEN` jika arti bisnis tidak spesifik.
- Perubahan status sensitif wajib menyimpan `actor`, `reason`, `before`, `after`, dan `timestamp`.
- Label UI boleh lebih ramah pengguna, tetapi enum backend harus tetap stabil untuk API, job async, analytics, dan audit.

## 3. Status reference for user

### Enum yang disarankan

- `ACTIVE`
- `INACTIVE`
- `SUSPENDED`
- `LOCKED`
- `DELETED_SOFT`

### Arti status

- `ACTIVE`: akun valid dan dapat login sesuai role serta policy akses.
- `INACTIVE`: akun tidak aktif untuk operasional biasa, tetapi belum dianggap pelanggaran.
- `SUSPENDED`: akun dibatasi karena kebijakan, investigasi, atau tindakan administratif.
- `LOCKED`: akun dikunci sementara karena alasan keamanan, misalnya terlalu banyak login gagal.
- `DELETED_SOFT`: akun dihapus secara lunak untuk retensi, tetapi histori tetap dipertahankan.

### Final state

- `DELETED_SOFT` diperlakukan sebagai final state operasional pada MVP.

## 4. Status reference for payment

### Enum yang disarankan

- `PENDING`
- `WAITING_CALLBACK`
- `PAID`
- `FAILED`
- `EXPIRED`
- `CANCELLED`
- `REFUNDED`

### Arti status

- `PENDING`: payment dibuat tetapi belum ada konfirmasi sukses.
- `WAITING_CALLBACK`: pembayaran sudah diinisiasi dan sistem menunggu hasil provider secara resmi.
- `PAID`: pembayaran sah dan efek finansial internal boleh diterapkan sekali secara idempotent.
- `FAILED`: pembayaran gagal diproses.
- `EXPIRED`: masa bayar habis.
- `CANCELLED`: order pembayaran dibatalkan secara sah.
- `REFUNDED`: dana telah direfund sesuai SOP.

### Final state

- `PAID`, `FAILED`, `EXPIRED`, `CANCELLED`, dan `REFUNDED` adalah final state.

## 5. Status reference for token package

### Enum yang disarankan

- `DRAFT`
- `ACTIVE`
- `INACTIVE`
- `ARCHIVED`

### Arti status

- `DRAFT`: package belum siap dijual.
- `ACTIVE`: package valid dan dapat dipakai untuk pembelian baru.
- `INACTIVE`: package tidak dijual untuk transaksi baru, tetapi histori lama tetap valid.
- `ARCHIVED`: package dipensiunkan secara permanen dari katalog aktif dan dipertahankan untuk histori.

### Final state

- `ARCHIVED` diperlakukan sebagai final state operasional.

## 6. Status reference for question

### Enum yang disarankan

- `DRAFT`
- `PUBLISHED`
- `UNPUBLISHED`
- `INACTIVE`
- `ARCHIVED`

### Arti status

- `DRAFT`: soal masih dapat diedit in-place.
- `PUBLISHED`: soal siap dipakai oleh test baru sesuai policy.
- `UNPUBLISHED`: soal ditarik dari penggunaan baru tanpa menghapus histori.
- `INACTIVE`: soal tidak boleh dipakai lagi untuk assignment baru.
- `ARCHIVED`: soal disimpan hanya untuk kebutuhan histori dan audit jangka panjang.

### Final state

- `ARCHIVED` adalah final state.

## 7. Status reference for test

### Enum yang disarankan

- `DRAFT`
- `PUBLISHED`
- `UNPUBLISHED`
- `INACTIVE`
- `ARCHIVED`

### Arti status

- `DRAFT`: test belum tersedia untuk peserta.
- `PUBLISHED`: test aktif untuk assignment atau pengerjaan baru sesuai konfigurasi.
- `UNPUBLISHED`: test ditarik dari penggunaan baru namun histori tetap valid.
- `INACTIVE`: test tidak dapat dipakai lagi untuk flow baru.
- `ARCHIVED`: test dipertahankan hanya untuk referensi historis.

### Final state

- `ARCHIVED` adalah final state.

## 8. Status reference for attempt

### Enum yang disarankan

- `NOT_STARTED`
- `IN_PROGRESS`
- `SUBMITTED`
- `AUTO_SUBMITTED`
- `EXPIRED`
- `INVALIDATED`

### Arti status

- `NOT_STARTED`: attempt sudah dibuat tetapi belum dimulai user.
- `IN_PROGRESS`: user sedang mengerjakan test.
- `SUBMITTED`: user submit secara normal.
- `AUTO_SUBMITTED`: sistem submit otomatis karena waktu habis atau policy tertentu.
- `EXPIRED`: attempt tidak valid dilanjutkan karena melewati batas waktu sebelum submit sah.
- `INVALIDATED`: attempt dibatalkan secara administratif dan wajib diaudit.

### Final state

- `SUBMITTED`, `AUTO_SUBMITTED`, `EXPIRED`, dan `INVALIDATED` adalah final state.

## 9. Status reference for result

### Enum yang disarankan

- `PENDING_GRADING`
- `PROCESSING`
- `FINAL`
- `REVIEW_REQUIRED`
- `CORRECTED`
- `INVALIDATED`

### Arti status

- `PENDING_GRADING`: result menunggu proses penilaian.
- `PROCESSING`: scoring sedang berjalan.
- `FINAL`: hasil akhir sah dan menjadi dasar report.
- `REVIEW_REQUIRED`: ada anomali atau kasus yang perlu review manual.
- `CORRECTED`: result final pernah dikoreksi melalui workflow sensitif yang sah.
- `INVALIDATED`: result dinyatakan tidak berlaku karena attempt atau scoring bermasalah.

### Final state

- `FINAL`, `CORRECTED`, dan `INVALIDATED` adalah final state.

## 10. Status reference for report

### Enum yang disarankan

- `QUEUED`
- `PROCESSING`
- `COMPLETED`
- `FAILED`
- `CANCELLED`
- `EXPIRED`

### Arti status

- `QUEUED`: report sudah diminta dan menunggu worker.
- `PROCESSING`: report sedang digenerate.
- `COMPLETED`: report siap dibaca atau diunduh.
- `FAILED`: generate gagal dan perlu investigasi atau retry.
- `CANCELLED`: generate dibatalkan secara sah.
- `EXPIRED`: artefak report atau akses file sudah kedaluwarsa sesuai retention.

### Final state

- `COMPLETED`, `FAILED`, `CANCELLED`, dan `EXPIRED` adalah final state.

## 11. Status reference for export job

### Enum yang disarankan

- `REQUESTED`
- `QUEUED`
- `PROCESSING`
- `COMPLETED`
- `FAILED`
- `EXPIRED`
- `CANCELLED`

### Arti status

- `REQUESTED`: request export diterima dan tervalidasi.
- `QUEUED`: job menunggu worker.
- `PROCESSING`: file sedang dibuat.
- `COMPLETED`: file siap diunduh sesuai permission.
- `FAILED`: generate gagal.
- `EXPIRED`: file hasil export tidak lagi tersedia karena retention.
- `CANCELLED`: request dibatalkan secara sah.

### Final state

- `COMPLETED`, `FAILED`, `EXPIRED`, dan `CANCELLED` adalah final state.

## 12. Transition rules and forbidden transitions

### Aturan umum

- Transisi hanya boleh terjadi melalui service atau workflow backend yang tervalidasi.
- Final state tidak boleh diturunkan ke state non-final kecuali ada SOP eksplisit, permission khusus, dan audit log lengkap.
- Callback, worker, atau retry job harus idempotent dan tidak boleh membuat transisi ganda yang menghasilkan efek bisnis berulang.
- UI tidak boleh mengirim enum arbitrer; backend harus whitelist semua transisi yang diizinkan.

### Transisi yang direkomendasikan

- `user`: `INACTIVE -> ACTIVE`, `ACTIVE -> SUSPENDED`, `SUSPENDED -> ACTIVE`, `ACTIVE -> DELETED_SOFT`, `INACTIVE -> DELETED_SOFT`.
- `payment`: `PENDING -> WAITING_CALLBACK`, `PENDING -> PAID`, `WAITING_CALLBACK -> PAID`, `PENDING -> FAILED`, `WAITING_CALLBACK -> FAILED`, `PENDING -> EXPIRED`, `PENDING -> CANCELLED`, `PAID -> REFUNDED`.
- `token package`: `DRAFT -> ACTIVE`, `ACTIVE -> INACTIVE`, `INACTIVE -> ACTIVE`, `INACTIVE -> ARCHIVED`.
- `question`: `DRAFT -> PUBLISHED`, `PUBLISHED -> UNPUBLISHED`, `UNPUBLISHED -> PUBLISHED`, `PUBLISHED -> INACTIVE`, `UNPUBLISHED -> INACTIVE`, `INACTIVE -> ARCHIVED`.
- `test`: `DRAFT -> PUBLISHED`, `PUBLISHED -> UNPUBLISHED`, `UNPUBLISHED -> PUBLISHED`, `PUBLISHED -> INACTIVE`, `UNPUBLISHED -> INACTIVE`, `INACTIVE -> ARCHIVED`.
- `attempt`: `NOT_STARTED -> IN_PROGRESS`, `IN_PROGRESS -> SUBMITTED`, `IN_PROGRESS -> AUTO_SUBMITTED`, `IN_PROGRESS -> EXPIRED`, `NOT_STARTED -> EXPIRED`, `SUBMITTED -> INVALIDATED` hanya jika ada workflow administratif yang sangat terbatas.
- `result`: `PENDING_GRADING -> PROCESSING`, `PROCESSING -> FINAL`, `PROCESSING -> REVIEW_REQUIRED`, `REVIEW_REQUIRED -> FINAL`, `FINAL -> CORRECTED` hanya melalui workflow koreksi sensitif, `FINAL -> INVALIDATED` hanya untuk kasus forensik yang sah.
- `report`: `QUEUED -> PROCESSING`, `PROCESSING -> COMPLETED`, `PROCESSING -> FAILED`, `QUEUED -> CANCELLED`, `COMPLETED -> EXPIRED`.
- `export job`: `REQUESTED -> QUEUED`, `QUEUED -> PROCESSING`, `PROCESSING -> COMPLETED`, `PROCESSING -> FAILED`, `REQUESTED -> CANCELLED`, `COMPLETED -> EXPIRED`.

### Forbidden transitions yang harus ditolak

- `payment`: `PAID -> PENDING`, `PAID -> FAILED`, `FAILED -> PAID` tanpa workflow koreksi resmi, `EXPIRED -> PAID` tanpa rekonsiliasi manual yang sah, `REFUNDED -> PAID`.
- `token package`: `ARCHIVED -> ACTIVE`, `ARCHIVED -> INACTIVE`.
- `question`: `ARCHIVED -> PUBLISHED`, `INACTIVE -> DRAFT`, `PUBLISHED -> DRAFT` jika soal pernah dipakai histori.
- `test`: `ARCHIVED -> PUBLISHED`, `INACTIVE -> DRAFT`, `PUBLISHED -> DRAFT` jika test pernah dipakai attempt.
- `attempt`: final state apa pun kembali ke `IN_PROGRESS`, `INVALIDATED -> SUBMITTED`, `EXPIRED -> SUBMITTED`.
- `result`: `CORRECTED -> PROCESSING`, `INVALIDATED -> FINAL`, `FINAL -> PROCESSING`.
- `report`: `FAILED -> PROCESSING` pada record yang sama jika desain sistem membuat job baru, `EXPIRED -> COMPLETED`.
- `export job`: `FAILED -> PROCESSING` pada record yang sama jika retry membuat job baru, `EXPIRED -> COMPLETED`.
- `user`: `DELETED_SOFT -> ACTIVE` pada MVP, kecuali kebijakan produk secara eksplisit mendukung restore dengan workflow terpisah.

## 13. UI label and operational notes

- Gunakan label UI yang konsisten, misalnya `ACTIVE` ditampilkan sebagai `Aktif`, `INACTIVE` sebagai `Nonaktif`, `SUSPENDED` sebagai `Ditangguhkan`, dan `WAITING_CALLBACK` sebagai `Menunggu callback`.
- Tampilkan enum teknis di detail admin hanya jika membantu investigasi; list utama cukup memakai label manusiawi.
- Final state harus memakai indikator visual yang jelas dan tidak menampilkan tombol aksi yang bertentangan.
- Status bermasalah seperti `FAILED`, `REVIEW_REQUIRED`, `LOCKED`, atau `INVALIDATED` harus mudah difilter.
- Untuk status async seperti `QUEUED` dan `PROCESSING`, tampilkan waktu request dan indikator SLA agar job macet mudah terdeteksi.
- Jangan menyamakan label UI dengan value enum dalam database bila ada kebutuhan lokalisasi atau perubahan copy.

## 14. Checklist implementasi

- Tetapkan enum status sebagai konstanta backend yang stabil per entitas.
- Tambahkan validasi transisi berbasis whitelist di service layer, bukan hanya di UI.
- Lindungi final state dengan guard backend dan permission sensitif.
- Simpan audit log untuk setiap perubahan status penting.
- Pastikan worker async dan callback memakai transisi idempotent.
- Gunakan label UI terpusat agar frontend tidak menduplikasi mapping status.
- Tambahkan filter admin berdasarkan status utama dan status bermasalah.
- Pastikan histori entity yang sudah final tidak rusak oleh edit in-place.
- Tambahkan test untuk allowed transitions, forbidden transitions, dan final state protection.

## 15. Kesimpulan

- Referensi ini menetapkan nama status yang eksplisit, enum uppercase yang stabil, serta guardrail transisi yang dapat langsung diterapkan.
- Fokus utamanya adalah menjaga konsistensi sistem admin, mencegah mutasi status yang ambigu, dan melindungi state final agar histori operasional tetap dapat dipercaya.
