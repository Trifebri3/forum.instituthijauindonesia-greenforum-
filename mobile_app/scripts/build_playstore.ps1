$ErrorActionPreference = "Stop"
$appDir = Split-Path -Parent $PSScriptRoot
Set-Location $appDir

if (-not (Get-Command flutter -ErrorAction SilentlyContinue)) {
    Write-Error "Flutter SDK belum terpasang atau belum ada di PATH. Pasang Flutter SDK terlebih dahulu sesuai PLAYSTORE_GUIDE.md."
}

$keyProps = Join-Path $appDir "android\key.properties"
if (-not (Test-Path $keyProps)) {
    Write-Warning "android/key.properties belum ditemukan! Build release akan memakai debug signing (tidak bisa diupload ke Play Store). Jalankan scripts/generate_keystore.ps1 terlebih dahulu."
}

flutter pub get
flutter analyze
flutter build appbundle --release
flutter build apk --release

Write-Host ""
Write-Host "=== BUILD SELESAI ==="
Write-Host "File Play Store (.aab): $appDir\build\app\outputs\bundle\release\app-release.aab"
Write-Host "File Test APK (.apk):   $appDir\build\app\outputs\flutter-apk\app-release.apk"
