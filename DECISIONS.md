# Keputusan Core

Dokumen ini mencatat keputusan yang sudah diambil beserta alasannya. Perubahan keputusan harus diperbarui di sini **pada perubahan kode yang sama**. Keputusan lama tidak dihapus: tandai "digantikan oleh Dxx".

Status: **Disepakati** (sudah diputuskan) atau **Asumsi** (dipakai di kode, belum dikonfirmasi).

## Data

**D01. UUID sebagai primary key.** Disepakati.
Konteks: id berurutan mudah ditebak dan sulit digabung antar sistem.
Konsekuensi: migrasi tabel pivot Spatie (`model_has_roles`, `model_has_permissions`) harus memakai `uuid` pada `model_morph_key` sebelum `migrate` dijalankan; salah satu langkah yang mudah terlupa pada proyek turunan.

**D02. Penonaktifan akun memakai soft delete.** Disepakati.
Konsekuensi: username dan email tetap terpakai setelah akun dinonaktifkan. Tidak ada hapus permanen di UI; jalur hapus permanen (jika diwajibkan hukum) dibuat terpisah.

## Autentikasi

**D03. Fortify sebagai backend autentikasi; halaman pra-login adalah Blade biasa dengan form POST ke route Fortify.** Disepakati.
Alasan: throttle, regenerasi sesi, alur 2FA, dan redirect dikelola satu pihak. Menulis ulang di Livewire berarti dua jalur yang bisa saling bertentangan.
Konsekuensi: Livewire hanya dipakai setelah login (Account, Users, Roles, Settings).

**D04. Login dengan email atau username.** Disepakati.
Detail: `fortify.username` tetap `email` dan **harus berupa kolom nyata**, karena Fortify membaca `$user->{username}` saat konfirmasi password. Kolom form itu menerima email atau username; pencocokannya dilakukan di `Fortify::authenticateUsing`. Waktu respons disamakan untuk akun yang tidak dikenal.

**D05. Pendaftaran publik default tertutup** (setelan `registration_enabled`). Asumsi.
Akun dibuat admin; undangan berupa tautan set password (alur reset password).
Catatan: masa berlaku tautan bawaan (60 menit) terlalu pendek untuk undangan.

**D06. Verifikasi email lewat tautan bertanda tangan, bukan kode OTP.** Disepakati.
Akun yang dibuat admin atau seeder otomatis terverifikasi.

**D07. 2FA TOTP bawaan Fortify, dengan konfirmasi dan kode pemulihan.** Disepakati.
Tindakan sensitif butuh konfirmasi password (`auth.password_timeout`, disarankan 900 detik).
Belum ada: reset 2FA oleh admin bagi pengguna yang kehilangan perangkat dan kode pemulihan.

**D08. Permintaan reset password dijawab sama untuk email dikenal maupun tidak.** Disepakati.
Alasan: mencegah pencarian akun. Konsekuensi: pengguna yang salah ketik tidak mendapat umpan balik.

## Otorisasi

**D09. Spatie Permission; enum `UserRole` dan `Ability` hanya data awal.** Disepakati.
Role tambahan dibuat lewat UI. Tabel `roles` punya kolom `level`, `is_system`, `description`.

**D10. Satu role per akun di UI.** Disepakati. Pivot tetap many-to-many; `primaryRole()` mengambil level tertinggi.

**D11. Hierarki "hanya di bawah".** Disepakati.
- Super Admin boleh mengelola semua akun, termasuk Super Admin lain.
- Admin dan Operator hanya mengelola akun dengan level lebih rendah (tidak sama).
- Tidak ada yang mengubah, menonaktifkan, atau mengganti role akunnya sendiri lewat halaman Users; perubahan diri sendiri lewat halaman Account.
- Super Admin terakhir tidak boleh dihapus atau diturunkan.

**D12. Aturan delegasi.** Disepakati.
Role yang diberikan harus berlevel di bawah pemberi (kecuali Super Admin). Permission yang dibagikan harus dipegang pemberi. Role sistem tidak dapat diubah atau dihapus. Role yang masih dipakai tidak dapat dihapus.

**D13. Seeder membuat role sistem sekali dan tidak menimpa permission hasil edit UI** (kecuali Super Admin yang mengikuti kode). Disepakati.
Konsekuensi: `Ability` baru tidak otomatis sampai ke Admin atau Operator; berikan lewat UI atau migrasi data. Cache permission dibersihkan manual di seeder karena `WithoutModelEvents` mematikan event model.

**D14. `Gate::before` Super Admin dibatasi pada nama permission di `Ability`.** Disepakati.
Alasan: aturan di policy (mis. super admin terakhir) tidak ikut terlewati.
Konsekuensi: pengecekan baru wajib lewat `$user->can('nama.permission')`, bukan `hasPermissionTo()`.

**D15. Level awal: Super Admin 100, Admin 80, Operator 50, Regular User 10.** Asumsi.

## Aplikasi

**D16. Setelan aplikasi memakai spatie/laravel-settings** (hanya General dan Mail). Disepakati.
Kredensial SMTP dan rahasia tetap di `.env`. `app.timezone` tidak diubah dari UI (hanya zona tampilan). Penerapan setelan di `boot()` dijaga agar tidak gagal saat tabel belum ada.

**D17. UI: komponen Blade buatan sendiri, Tailwind v4, token warna `brand-*`.** Disepakati.
Navigasi memakai `wire:navigate` dengan bar progres bawaan Livewire.

**D18. Notifikasi.** Disepakati.
Toast (Alpine) untuk konfirmasi tindakan; alert inline untuk pesan yang harus tetap terlihat; toast error menetap sampai ditutup; pesan setelah redirect lewat flash session.

**D19. Halaman error satu komponen tanpa JavaScript.** Disepakati.
Pesan exception tidak ditampilkan, kecuali pesan 403 yang ditulis sendiri.

**D20. Promo sidebar: setelah ditutup, disembunyikan sampai login baru** (flag di sesi server). Disepakati.

## Cakupan dan proses

**D21. Units tidak termasuk Core; ditambahkan per aplikasi.** Disepakati.
Titik sambung tunggal: `User::scopeVisibleTo()` dan `User::isVisibleTo()`. Keduanya harus konsisten; daftar dan akses langsung per id sama-sama wajib dibatasi.

**D22. Pengujian dengan Pest.** Disepakati.
Matriks policy (aktor × target × aksi) harus lulus sebelum perubahan aturan digabung. Ubah tabelnya lebih dulu, baru kodenya.

**D23. Menu sidebar disaring otomatis oleh `App\Support\Navigation`.** Disepakati.
Item tampil hanya jika route-nya terdaftar, lolos `can`, dan flag `when` aktif; grup atau induk tanpa anak yang tampil ikut disembunyikan.
Konsekuensi: menambah menu cukup menyunting `config/admin.php`; menu tanpa halaman tidak pernah menjadi tautan mati. Kekurangannya, salah ketik nama route membuat item hilang tanpa error, jadi pemeriksaan kesiapan di Showcase dan tes `Navigation` wajib dijaga.

**D24. Halaman Docs untuk developer dan AI agent, hanya di lingkungan local.** Disepakati.
Route `showcase` (label menu "Docs"), dikendalikan `SHOWCASE_ENABLED` (default: aktif hanya bila `APP_ENV=local`); tidak terdaftar di production. Isinya: penjelasan Core, cara memakai, contoh komponen yang dirender dari kode yang sama dengan yang ditampilkan, inventaris yang dihitung dari aplikasi berjalan, serta `REQUIREMENTS.md`, `DECISIONS.md`, dan `AGENTS.md` yang dirender dari berkas.

**D25. Penulisan role hanya lewat Action.** Disepakati.
`SaveRole`, `DeleteRole`, dan `ChangeRole` adalah satu-satunya jalur tulis. Livewire dan HTTP hanya adaptor tipis; aturan validasi satu sumber (`RoleRules`). Konsekuensi: satu `Role::create()` atau `syncRoles()` di tempat lain membuka celah eskalasi hak.

**D26. API v1 baca-saja secara bawaan.** Disepakati.
Token pribadi Sanctum, prefix `/api/v1`, respons selalu JSON untuk `api/*`, dibatasi 60 permintaan per menit per pengguna. Endpoint tulis (role) hanya terdaftar bila `ADMIN_API_WRITES=true`. Dokumentasi otomatis lewat Scramble di `/docs/api`; di luar local hanya Super Admin yang bisa membukanya, dan `scramble:export` dipakai untuk berbagi berkas.

**D27. Akses API diputuskan empat lapis.** Disepakati.
Token sah, pemilik memegang `api.access`, token punya scope endpoint itu, dan policy mengizinkan. Scope yang boleh dipilih dibatasi permission pemilik (`ApiScope::requires()`). Token: maksimal 5 per akun, berlaku 30, 90, atau 180 hari (tanpa "selamanya"), dibuat dengan konfirmasi password, ditampilkan sekali. Dicabut otomatis saat akun dinonaktifkan, password direset, atau role pemilik kehilangan `api.access` lewat halaman Users; bila izin dicabut dari role, token tidur tanpa dihapus.

**D28. Integrasi antar-sistem sebaiknya memakai akun layanan.** Asumsi.
Token pribadi ikut mati ketika pegawainya pindah. Penerbitan token oleh admin untuk akun layanan belum ada (sementara lewat tinker).

**D29. Pencarian global memakai pola `SearchSource`.** Disepakati.
Tiap model punya satu kelas yang mendeklarasikan kolom (notasi titik untuk relasi), judul, keterangan, dan URL; mesinnya generik dan hanya mencari sumber yang terdaftar di `config('admin.search')` (opt-in). Kata kunci dipecah per kata (semua kata harus cocok), minimal 2 karakter, maksimal 5 kata, 5 hasil per kelompok. Keamanan ada di `canSearch` dan `query` tiap sumber. Halaman tidak ikut dicari.

**D30. Notifikasi akun (lonceng) memakai notifikasi database.** Disepakati.
Satu kelas `AccountNotice` (teks dan path relatif saja). Empat peristiwa: role diubah orang lain, token dicabut admin, password diganti (lewat `User::changePassword()`), dan 2FA yang sudah terkonfirmasi dimatikan. Hanya untuk pemilik akun, tanpa polling, dibersihkan harian (dibaca lebih dari 30 hari, tak pernah dibaca lebih dari 180 hari). Notifikasi tidak menggantikan email untuk peristiwa keamanan.

**D31. Dashboard Core netral.** Disepakati.
Sapaan memakai zona waktu tampilan dari Settings, kartu status akun untuk semua pengguna, ringkasan akun dan akun terbaru hanya bagi yang boleh melihat pengguna, dan titik sambung `dashboard/extra.blade.php` untuk widget aplikasi.

**D32. Landing publik dikendalikan `starter.landing`.** Disepakati.
Tombol utama mengarah ke pendaftaran hanya bila `registration_enabled` aktif; jika tidak, ke halaman masuk.

**D33. Komponen unggah berkas khusus Livewire, satu berkas.** Disepakati.
Pemeriksaan jenis dan ukuran di browser hanya kenyamanan; validasi server menentukan. Simpan di disk non-publik. Tidak dirender interaktif di halaman Docs.

**D34. Dokumentasi diperlakukan sebagai bagian dari kode.** Disepakati.
`AGENTS.md` adalah pintu masuk AI agent, `DECISIONS.md` dan `REQUIREMENTS.md` dirender di halaman Docs, dan `php artisan core:inventory` menghasilkan inventaris nyata dalam JSON. Bila dokumen berbeda dari inventaris, inventaris yang dipercaya.

**D35. Nama route inti adalah kontrak.** Disepakati.
`dashboard`, `profile`, `account.details`, `account.security`, `account.api`, `settings.general`, `settings.mail`, `users.index`, `roles.index`, `search`, `notifications.*`. Mengubahnya berarti memperbarui semua pemanggil; pemeriksaan kesiapan di halaman Docs memverifikasi keberadaannya.

**D36. Dokumen proyek tidak dibuat atau diubah agen tanpa diminta pemilik.** Disepakati.
Bila perubahan membuat `DECISIONS.md` atau `REQUIREMENTS.md` usang, agen menyebutkannya dalam balasan.

## Pertanyaan terbuka
- **Q01.** Palet: kode memakai Tailwind murni dengan token `brand-*` (indigo, mengikuti referensi desain). Jika tema DaisyUI dengan primary merah masih dikehendaki, pilih salah satu; keduanya tidak boleh hidup bersamaan.
- **Q02.** Masa berlaku tautan undangan akun baru.
- **Q03.** Siapa yang boleh mereset 2FA pengguna lain, dan bagaimana dicatat.
- **Q04.** Pencatatan aktivitas (perubahan role, penonaktifan akun, perubahan setelan).
- **Q05.** Akun layanan untuk integrasi antar-sistem: token diterbitkan admin untuk akun layanan (belum ada UI), dan batas antara Core dan proyek.
- **Q06.** Tombol bantuan "?" di topbar ditunda. Tentukan isinya (dokumentasi, kontak, pintasan) sebelum dibuat.
- **Q07.** Notifikasi keamanan (password, 2FA) lewat email, karena korban pembajakan akun tidak melihat lonceng.
- **Q08.** Pencarian untuk layar kecil; kotak saat ini hanya tampil mulai lebar `md`.
- **Q09.** Apakah akun berlevel tinggi wajib memakai 2FA.
