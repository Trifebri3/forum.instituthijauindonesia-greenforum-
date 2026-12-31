# Panduan Build & Publish **Green Forum IHI** ke Google Play Store

Aplikasi Flutter di folder `mobile_app/` sudah dikonfigurasi untuk **100% sinkron dengan web** (`https://forum.instituthijauindonesia.or.id`) melalui REST API `/api/v1/forum/*` dan memenuhi standar teknis Google Play Store (`targetSdk 35`, `minSdk 23`, R8/ProGuard, Deep Links, Network Security HTTPS).

---

## 1. Prasyarat di Komputer Build (Windows)
Saat ini **Android SDK** sudah terdeteksi di komputer Anda (`C:\Users\try\AppData\Local\Android\Sdk`), namun **Flutter SDK** dan **Java JDK 17** belum ada di `PATH`.

1. **Install Flutter SDK**:
   - Unduh Flutter SDK Windows dari <https://docs.flutter.dev/get-started/install/windows>
   - Ekstrak ke `C:\src\flutter`, lalu tambahkan `C:\src\flutter\bin` ke Environment Variables (`PATH`).
2. **Install Java JDK 17** (atau gunakan JBR bawaan Android Studio):
   - Jalankan `flutter doctor --android-licenses` dan setujui semua lisensi (`y`).

---

## 2. Buat Upload Keystore (Wajib untuk Play Store)
Jalankan dari folder `mobile_app/`:

```powershell
.\scripts\generate_keystore.ps1 -StorePassword "PASSWORD_KUAT_ANDA" -KeyPassword "PASSWORD_KUAT_ANDA"
```

> **PENTING**: Simpan `android/app/upload-keystore.jks` dan password-nya di tempat aman. Jangan pernah meng-commit ke Git.

---

## 3. Siapkan Ikon Aplikasi (Launcher Icon)
Tambahkan file logo PNG `1024x1024` (misalnya `assets/icon.png`), lalu tambahkan konfigurasi `flutter_launcher_icons` di `pubspec.yaml` dan jalankan:

```powershell
dart run flutter_launcher_icons
```

---

## 4. Build Android App Bundle (`.aab`) untuk Play Store
Jalankan skrip build otomatis:

```powershell
.\scripts\build_playstore.ps1
```

Hasil build:
- **Play Store Bundle**: `build/app/outputs/bundle/release/app-release.aab` (upload file ini ke Google Play Console)
- **APK Uji Coba**: `build/app/outputs/flutter-apk/app-release.apk`

---

## 5. Checklist Google Play Console
1. **Application ID**: `id.or.instituthijauindonesia.forum`
2. **App Content -> Privacy Policy**: Masukkan URL kebijakan privasi `https://forum.instituthijauindonesia.or.id/privacy-policy`
3. **Data Safety**:
   - Data yang dikumpulkan: Nama, Email, Foto Profil, Konten Pengguna (Postingan/Komentar/Pesan), Lokasi Perkiraan/Akurat (opsional untuk fitur *Radar Pindai Rekan*).
   - Enkripsi in-transit: **Ya** (HTTPS).
   - Penghapusan akun/data: Sediakan mekanisme permintaan hapus akun.
4. **Permissions Declaration**:
   - `ACCESS_FINE_LOCATION` / `ACCESS_COARSE_LOCATION`: Digunakan secara opsional dengan persetujuan eksplisit pengguna untuk fitur *Radar Pindai Rekan*.
   - `CAMERA` & `READ_MEDIA_IMAGES`: Untuk mengunggah foto pada diskusi.
5. **Aset Store Listing**:
   - Ikon 512x512 px (PNG)
   - Feature Graphic 1024x500 px
   - Minimal 2 Screenshot HP (1080x1920 atau 9:16)
