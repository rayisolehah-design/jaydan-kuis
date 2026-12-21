# API Camping Gear Rental

Semua endpoint API memakai autentikasi sesi petugas. Setelah login, browser mengirim cookie sesi dan header `X-CSRF-TOKEN`.

Akunk demo: username `petugas`, password `petugas123`.

## GET `/api/equipment`
Mengambil daftar inventaris.

Contoh respons:
```json
[{"id":1,"name":"Tenda Kapasitas 4 Orang","category":"Tenda","capacity":4,"unit":"buah","stock":6}]
```

## POST `/api/equipment`
Membuat alat. Request:
```json
{"name":"Kompor Portable","category":"Masak","capacity":null,"unit":"buah","stock":8,"description":"Kompor gas portable"}
```

## PATCH `/api/equipment/{id}`
Mengubah alat dengan bentuk request yang sama seperti POST.

## DELETE `/api/equipment/{id}`
Menghapus alat. Endpoint ini tidak menyentuh data penyewaan.

## GET `/api/rentals/pending-returns`
Daftar sewa berstatus `dipesan` atau `diambil`. Yang terlambat (`diambil`, `return_date < today`) ditampilkan paling atas; sisanya urut `return_date ASC`.

Contoh respons:
```json
[{"id":5,"renter_name":"Budi","phone":"0812","pickup_date":"2026-12-20","return_date":"2026-12-22","status":"diambil","items":[]}]
```

## GET `/api/rentals/history?phone=0812`
Riwayat penyewa berdasarkan nomor HP, beserta ringkasan jumlah terlambat dan batal.

Contoh respons:
```json
{"summary":{"late_count":1,"cancelled_count":1},"rentals":[]}
```

## POST `/api/rentals`
Membuat sewa. Sistem memakai transaksi, lock, dan cek overlap tanggal untuk status `dipesan`/`diambil`.

Request:
```json
{"renter_name":"Budi","phone":"0812","address":"Bandung","pickup_date":"2026-12-21","return_date":"2026-12-24","notes":"","items":[{"equipment_id":1,"quantity":1},{"equipment_id":3,"quantity":2}]}
```

Respons `201` berisi sewa beserta item. Jika stok tidak cukup, respons `422` berisi pesan stok tersedia.

## PUT `/api/rentals/{id}`
Mengubah data dan item sewa dengan request yang sama seperti POST. Sewa sendiri dikecualikan saat menghitung ketersediaan.

## PATCH `/api/rentals/{id}/status`
Mengubah status tanpa menghapus data. Request:
```json
{"status":"kembali"}
```
Status valid: `dipesan`, `diambil`, `kembali`, `batal`. Saat `kembali`, `returned_at` diisi waktu sekarang.

## POST `/api/rentals/ai-recommendation`
Menerima cerita kebutuhan dan rentang tanggal. Server menolak cerita di luar konteks penyewaan alat camping sebelum memanggil OmniRoute, lalu mengirim hanya alat yang benar-benar tersedia beserta tanggal dan durasi malam.

Request:
```json
{"story":"Empat orang camping tiga hari, butuh tenda dan masak","pickup_date":"2026-12-21","return_date":"2026-12-24"}
```

Respons sukses `200`:
```json
{"ai_available":true,"in_scope":true,"summary":"Paket untuk empat orang camping.","items":[{"equipment_id":1,"quantity":1,"reason":"Tenda untuk empat orang."}]}
```

Jika OmniRoute gagal atau JSON tidak valid, respons `503`:
```json
{"ai_available":false,"in_scope":true,"items":[],"message":"Saran AI belum tersedia. Silakan pilih alat secara manual."}
```

Jika cerita di luar konteks, respons `422` dan draft paket tidak diubah:
```json
{"ai_available":true,"in_scope":false,"items":[],"message":"Cerita di luar konteks penyewaan alat camping. Silakan ceritakan kebutuhan camping/pendakian atau pilih alat manual."}
```

## Konfigurasi OmniRoute
Isi `.env` tanpa menaruh key di JavaScript/Blade:
```env
OMNI_API_KEY=
OMNI_MODEL=
OMNI_ENDPOINT=
```
Kode membaca `config('services.omni.key')`, `config('services.omni.model')`, dan `config('services.omni.endpoint')`.
