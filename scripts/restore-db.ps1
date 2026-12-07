# Restaura un .dump generado por backup-db.ps1 sobre la BD del .env.
# CUIDADO: reemplaza objetos de la base (modo --clean).
# Uso:
#   powershell -ExecutionPolicy Bypass -File scripts\restore-db.ps1
#   powershell -ExecutionPolicy Bypass -File scripts\restore-db.ps1 -DumpPath "storage\backups\archivo.dump"

param(
    [string]$DumpPath = ''
)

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
    throw "DB_CONNECTION=$conn. Este script solo restaura PostgreSQL (pgsql)."
}

if ([string]::IsNullOrWhiteSpace($DumpPath)) {
    $latest = Get-ChildItem (Join-Path $root 'storage\backups\*.dump') -ErrorAction SilentlyContinue |
        Sort-Object LastWriteTime -Descending |
        Select-Object -First 1
    if (-not $latest) { throw 'No hay archivos .dump en storage\backups. Indique -DumpPath.' }
    $DumpPath = $latest.FullName
} elseif (-not [System.IO.Path]::IsPathRooted($DumpPath)) {
    $DumpPath = Join-Path $root $DumpPath
}

if (-not (Test-Path $DumpPath)) { throw "No existe el dump: $DumpPath" }

$hostName = Get-DotEnvValue 'DB_HOST'
$port = Get-DotEnvValue 'DB_PORT'
$db = Get-DotEnvValue 'DB_DATABASE'
$user = Get-DotEnvValue 'DB_USERNAME'
$env:PGPASSWORD = Get-DotEnvValue 'DB_PASSWORD'

$pgRestore = 'C:\laragon\bin\postgresql\postgresql-18.3-1-windows-x64-binaries\bin\pg_restore.exe'
if (-not (Test-Path $pgRestore)) {
    $found = Get-ChildItem -Path 'C:\laragon\bin\postgresql','C:\Program Files\PostgreSQL' -Recurse -Filter 'pg_restore.exe' -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $found) { throw 'No se encontro pg_restore.exe' }
    $pgRestore = $found.FullName
}

Write-Host "Restaurando:"
Write-Host $DumpPath
Write-Host "Hacia BD: $db @ ${hostName}:${port}"

& $pgRestore -h $hostName -p $port -U $user -d $db --clean --if-exists --no-owner --no-acl $DumpPath
$code = $LASTEXITCODE
Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue

# pg_restore puede devolver 1 por avisos no fatales
if ($code -gt 1) { throw "pg_restore fallo con codigo $code" }

Write-Host "Restore finalizado (codigo $code)."
Write-Host "Sugerido: php artisan config:clear"
