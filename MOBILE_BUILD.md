# Panduan Build Android (.apk / .aab) & iOS (.ipa)

Proyek Laravel ini sudah dilengkapi folder [`mobile/`](mobile/) berisi konfigurasi **Capacitor** untuk membungkus aplikasi web ke dalam aplikasi native **Android (`.apk` / `.aab`)** dan **iOS (`.ipa`)**.

---

## Prasyarat Utama
1. **Deploy aplikasi Laravel ke server dengan HTTPS** (misal `https://absen.genbitegal.org`).
   - Wajib HTTPS agar session cookie, login, dan izin kamera pemindai QR berjalan di Android & iOS.
2. Ubah `"url"` pada [`mobile/capacitor.config.json`](mobile/capacitor.config.json) sesuai domain produksi Anda:
   ```json
   "server": {
     "url": "https://DOMAIN-ANDA.com",
     "cleartext": false,
     "errorPath": "index.html"
   }
   ```

---

## Langkah 1 — Inisialisasi Proyek Mobile
Jalankan dari folder `mobile/`:

```powershell
cd mobile
npm install
npx cap add android
npx cap add ios
```

> Catatan: `npx cap add ios` dapat dijalankan di macOS atau CI/CD macOS runner; di Windows Anda dapat langsung menambahkan platform `android` terlebih dahulu.

---

## Langkah 2 — Tambahkan Izin Kamera (Wajib untuk Scan QR Admin)

### Android (`mobile/android/app/src/main/AndroidManifest.xml`)
Pastikan baris berikut ada sebelum tag `<application>`:
```xml
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.CAMERA" />
```

### iOS (`mobile/ios/App/App/Info.plist`)
Pastikan key berikut ada di dalam `<dict>`:
```xml
<key>NSCameraUsageDescription</key>
<string>Kamera digunakan oleh admin untuk memindai QR Code presensi peserta kegiatan GenBI Tegal.</string>
```

---

## Langkah 3 — Build File `.apk` (Android)

1. Sinkronkan konfigurasi & ikon:
   ```powershell
   cd mobile
   npx cap sync android
   ```
   *(Opsional: pasang `@capacitor/assets` untuk meng-generate ikon & splash screen Android/iOS otomatis dari `public/icons/icon-512.png`).*
2. Buka di **Android Studio**:
   ```powershell
   npx cap open android
   ```
3. Di Android Studio:
   - Untuk file install langsung (`.apk`): pilih menu **Build → Build Bundle(s) / APK(s) → Build APK(s)** (atau **Generate Signed Bundle / APK** dengan keystore untuk distribusi resmi).
   - Output `.apk` berada di `mobile/android/app/build/outputs/apk/release/app-release.apk`.

### Alternatif Cepat Khusus Android (Tanpa Android Studio)
Setelah website online dengan HTTPS, Anda juga bisa membuka **https://www.pwabuilder.com**, masukkan domain website Anda, lalu pilih **Package for Stores → Android** untuk langsung mengunduh `.apk` / `.aab` (*Trusted Web Activity*).

---

## Langkah 4 — Build File `.ipa` (iOS)

Untuk menghasilkan `.ipa`, Apple mewajibkan build di **macOS dengan Xcode** (atau layanan cloud build seperti **Codemagic** / **GitHub Actions macOS Runner**) serta akun **Apple Developer Program**:

1. Di macOS:
   ```bash
   cd mobile
   npx cap sync ios
   npx cap open ios
   ```
2. Di **Xcode**:
   - Pilih target **App → Signing & Capabilities**, pilih **Team** Apple Developer Anda.
   - Pastikan *Bundle Identifier* sama dengan `appId` (`org.genbitegal.absensi`).
   - Pilih menu **Product → Archive**, lalu **Distribute App** (via *TestFlight / App Store Connect*, atau *Ad-Hoc* / *Release Testing* untuk mengekspor file `.ipa`).
