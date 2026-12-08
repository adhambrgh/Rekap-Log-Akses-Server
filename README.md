# Rekap Log Akses Server

Script PHP kecil buat baca file log akses server, lalu keluarin rekap dalam JSON. Nggak pakai framework atau Composer, cukup PHP 8.0 ke atas (saya tes di 8.4).

## Jalanin

```bash
php log_summary.php log.txt
```

Path file log dikasih lewat argumen, jadi nggak nempel di kode. Hasilnya kira-kira gini:

```json
{
    "baris_valid": 8,
    "baris_tidak_valid": 1,
    "status": { "2xx": 5, "4xx": 2, "5xx": 1 },
    "endpoint_terlambat": [
        { "endpoint": "/api/users", "rata_rata_ms": 393.33 },
        { "endpoint": "/api/login", "rata_rata_ms": 270 },
        { "endpoint": "/api/products", "rata_rata_ms": 75 }
    ],
    "jam_tersibuk": { "rentang": "08:00-08:59", "jumlah_request": 4 }
}
```

## Test

```bash
php test.php
```

Test-nya assert biasa, bukan PHPUnit. Kalau muncul `SEMUA TEST LULUS` berarti aman.

## Kenapa diputusin gini

Format baris yang dianggap valid:

```
2026-07-06 08:01:12 GET /api/users 200 120ms
```

Beberapa hal yang saya putusin sendiri pas ngerjain:

- Method HTTP yang diterima cuma GET/POST/PUT/PATCH/DELETE/HEAD/OPTIONS. Selain itu langsung dianggap baris rusak, karena log server normalnya nggak ngeluarin method aneh.
- Status 3xx tetap dihitung baris valid, tapi nggak masuk grup 2xx/4xx/5xx. Soalnya soal cuma minta tiga grup itu, jadi saya biarin 3xx lolos tanpa masuk hitungan.
- Durasi boleh desimal (`120.5ms`), nggak harus bulat.
- Tanggal sama jam beneran dicek valid atau nggak, jadi `2026-13-40` bakal ditolak walau formatnya keliatan oke.
- Kalau rata-rata durasi dua endpoint sama, urutannya alfabetis. Kalau jumlah request per jam sama, ambil jam paling awal. Biar hasilnya selalu sama tiap dijalanin ulang.
- Baris kosong atau ngaco dilewati aja, program nggak berhenti.
- File dibaca baris per baris, jadi aman buat file yang gede.

## Isi folder

`log_summary.php` programnya, `log.txt` contoh dari soal, `test.php` buat ngetes, sama README ini.
