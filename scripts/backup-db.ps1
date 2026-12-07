# Respaldo PostgreSQL de la app (lee host/puerto/bd/usuario/clave desde .env).
# Uso: powershell -ExecutionPolicy Bypass -File scripts\backup-db.ps1

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

function Get-DotEnvValue([string]$key) {
    $line = Get-Content "$root\.env" | Where-Object { $_ -match "^$key=" } | Select-Object -First 1
    if (-not $line) { throw "No se encontro $key en .env" }
    return ($line -replace "^$key=", '').Trim().Trim('"').Trim("'")
}

$conn = Get-DotEnvValue 'DB_CONNECTION'
if ($conn -ne 'pgsql') {
    throw "DB_CONNECTION=$conn. Este script solo respalda PostgreSQL (pgsql)."
}

$hostName = Get-DotEnvValue 'DB_HOST'
$port = Get-DotEnvValue 'DB_PORT'
$db = Get-DotEnvValue 'DB_DATABASE'
$user = Get-DotEnvValue 'DB_USERNAME'
$env:PGPASSWORD = Get-DotEnvValue 'DB_PASSWORD'

$pgDump = 'C:\laragon\bin\postgresql\postgresql-18.3-1-windows-x64-binaries\bin\pg_dump.exe'
if (-not (Test-Path $pgDump)) {
    $found = Get-ChildItem -Path 'C:\laragon\bin\postgresql','C:\Program Files\PostgreSQL' -Recurse -Filter 'pg_dump.exe' -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $found) { throw 'No se encontro pg_dump.exe' }
    $pgDump = $found.FullName
}

$dir = Join-Path $root 'storage\backups'
New-Item -ItemType Directory -Force -Path $dir | Out-Null
$stamp = Get-Date -Format 'yyyyMMdd_HHmmss'
$out = Join-Path $dir "inventario_de_lenguas_$stamp.dump"

& $pgDump -h $hostName -p $port -U $user -d $db -F c -f $out
if ($LASTEXITCODE -ne 0) { throw "pg_dump fallo con codigo $LASTEXITCODE" }

Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
Write-Host "Backup OK:"
Write-Host $out
Get-Item $out | Format-List FullName, Length, LastWriteTime
