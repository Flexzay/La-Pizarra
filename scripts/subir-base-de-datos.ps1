<#
    Copia la base de datos local (Laragon) a MySQL de Aiven.

    Uso (desde la carpeta del proyecto, en PowerShell):
        .\scripts\subir-base-de-datos.ps1 -Servidor "mysql-xxxx.aivencloud.com" -Puerto 12345

    Te pedirá la contraseña de Aiven (no se muestra al escribirla y no se guarda en ningún archivo).
    Necesita el certificado de Aiven en database\certs\aiven-ca.pem (se descarga en la consola de Aiven: "CA certificate").
    OJO: reemplaza las tablas que ya existan en la base de Aiven.
#>
param(
    [Parameter(Mandatory = $true)] [string] $Servidor,
    [Parameter(Mandatory = $true)] [int] $Puerto,
    [string] $Usuario = 'avnadmin',
    [string] $BaseDeDatos = 'defaultdb',
    [string] $BaseLocal = 'golstats'
)

$ErrorActionPreference = 'Stop'

$mysqlBin = Get-ChildItem 'C:\laragon\bin\mysql' -Directory | Sort-Object Name -Descending | Select-Object -First 1
$mysql = Join-Path $mysqlBin.FullName 'bin\mysql.exe'
$mysqldump = Join-Path $mysqlBin.FullName 'bin\mysqldump.exe'
$ca = Join-Path $PSScriptRoot '..\database\certs\aiven-ca.pem' | Resolve-Path -ErrorAction SilentlyContinue

if (-not $ca) {
    Write-Error 'Falta database\certs\aiven-ca.pem. Descárgalo en Aiven (Overview > CA certificate) y guárdalo ahí.'
}

$respaldo = Join-Path $env:TEMP 'la-pizarra-dump.sql'

Write-Host "1/2 Exportando la base local '$BaseLocal'..." -ForegroundColor Cyan
& $mysqldump -u root --single-transaction --set-gtid-purged=OFF --no-tablespaces --default-character-set=utf8mb4 `
    --result-file=$respaldo $BaseLocal
if ($LASTEXITCODE -ne 0) { Write-Error 'No se pudo exportar. ¿Está encendido MySQL en Laragon?' }
Write-Host ("   Listo: {0:N1} MB" -f ((Get-Item $respaldo).Length / 1MB))

$clave = Read-Host 'Contraseña de Aiven' -AsSecureString
$env:MYSQL_PWD = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($clave))

try {
    Write-Host "2/2 Subiendo a Aiven ($Servidor)... puede tardar unos minutos." -ForegroundColor Cyan
    cmd /c "`"$mysql`" -h $Servidor -P $Puerto -u $Usuario --ssl-mode=VERIFY_CA --ssl-ca=`"$ca`" --default-character-set=utf8mb4 $BaseDeDatos < `"$respaldo`""
    if ($LASTEXITCODE -ne 0) { Write-Error 'Falló la subida. Revisa el servidor, el puerto y la contraseña.' }

    $partidos = & $mysql -h $Servidor -P $Puerto -u $Usuario --ssl-mode=VERIFY_CA --ssl-ca="$ca" -N -e 'SELECT COUNT(*) FROM fixtures' $BaseDeDatos
    Write-Host "Listo. Partidos en Aiven: $partidos" -ForegroundColor Green
}
finally {
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
    Remove-Item $respaldo -ErrorAction SilentlyContinue
}
