param(
    [Parameter(Mandatory=$true)]
    [string]$StorePassword,
    [Parameter(Mandatory=$true)]
    [string]$KeyPassword
)

$ErrorActionPreference = "Stop"
$appDir = Split-Path -Parent $PSScriptRoot
$keystorePath = Join-Path $appDir "android\app\upload-keystore.jks"
$keyPropsPath = Join-Path $appDir "android\key.properties"

if (Test-Path $keystorePath) {
    Write-Host "Keystore sudah ada di $keystorePath"
    exit 0
}

keytool -genkey -v `
    -keystore $keystorePath `
    -storetype JKS `
    -keyalg RSA `
    -keysize 2048 `
    -validity 10000 `
    -alias upload `
    -storepass $StorePassword `
    -keypass $KeyPassword `
    -dname "CN=Institut Hijau Indonesia, OU=Green Forum, O=Institut Hijau Indonesia, L=Jakarta, ST=DKI Jakarta, C=ID"

@"
storePassword=$StorePassword
keyPassword=$KeyPassword
keyAlias=upload
storeFile=upload-keystore.jks
"@ | Set-Content -Path $keyPropsPath -Encoding UTF8

Write-Host "Keystore & android/key.properties berhasil dibuat!"
Write-Host "PENTING: Simpan file upload-keystore.jks dan password-nya di tempat aman (diperlukan untuk update aplikasi di Play Store)."
