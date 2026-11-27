# Program finance manual

Finance menampilkan program dari katalog website (tour, fun activity, mobil/rental, dan transfer), serta program tambahan yang diinput melalui **Finance → Tambah Program**. Keduanya dapat dipakai untuk pencatatan transaksi.

## Aktivasi

Jalankan migrasi sebelum menggunakan kode ini:

```sh
php artisan migrate
```

Kolom `is_finance` pada tabel layanan membedakan kepemilikan data. Model website hanya membaca nilai `false`; model pada `App\Models\Finance` membaca kedua sumber. Ini berlaku untuk daftar, detail, pilihan transaksi, piutang, dan laporan program. Program yang dibuat melalui finance selalu ditandai `true`, tidak muncul di website, dan tidak dapat diterbitkan melalui admin konten website, sekalipun statusnya Show.

## Data lama

Migrasi tidak menghapus program maupun transaksi. Seluruh program lama tetap dianggap milik website, termasuk yang berstatus Hide, karena status Hide bukan bukti bahwa program dibuat dari finance.

Program katalog lama tetap muncul di finance, dan relasi transaksi historis tetap dapat membaca nama programnya. Jika ada program manual finance dari implementasi sebelumnya yang perlu disembunyikan dari katalog website, identifikasi ID-nya terlebih dahulu, lalu pindahkan kepemilikannya secara terkontrol dengan mengubah `is_finance` menjadi `true`. Jangan menandai semua program Hide secara otomatis.

Secara fisik tabel layanan masih dipakai bersama untuk mempertahankan foreign key dan ID transaksi yang sudah ada; data dipisahkan secara logis, bukan dengan database terpisah.
