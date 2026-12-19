param(
    [int]$Port = 8001
)

$ErrorActionPreference = 'Stop'
$ProjectDir = Split-Path -Parent $MyInvocation.MyCommand.Path

# Cari executable PHP (PATH atau XAMPP default)
$PhpExe = $null
$PhpCmd = Get-Command php -ErrorAction SilentlyContinue
if ($PhpCmd) {
    $PhpExe = $PhpCmd.Source
} elseif (Test-Path 'C:\xampp\php\php.exe') {
    $PhpExe = 'C:\xampp\php\php.exe'
} elseif (Test-Path 'C:\laragon\bin\php') {
    $Found = Get-ChildItem 'C:\laragon\bin\php' -Filter 'php.exe' -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($Found) { $PhpExe = $Found.FullName }
}

if (-not $PhpExe) {
    Write-Host 'PHP tidak ditemukan. Pastikan XAMPP/Laragon terpasang atau php ada di PATH.' -ForegroundColor Red
    exit 1
}

# Jika port sedang dipakai, cari otomatis port kosong berikutnya
function Test-PortInUse([int]$p) {
    $conn = Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue
    return $null -ne $conn
}

$SelectedPort = $Port
while (Test-PortInUse $SelectedPort) {
    Write-Host "Port $SelectedPort sedang dipakai, mencoba port berikutnya..." -ForegroundColor DarkYellow
    $SelectedPort++
}

Write-Host "Menjalankan Daftar Nama Obat di http://localhost:$SelectedPort ..." -ForegroundColor Cyan
Write-Host "PHP: $PhpExe" -ForegroundColor DarkGray
Write-Host "Tekan Ctrl+C untuk menghentikan server.`n" -ForegroundColor Yellow

Set-Location $ProjectDir
& $PhpExe -S "localhost:$SelectedPort" router.php
