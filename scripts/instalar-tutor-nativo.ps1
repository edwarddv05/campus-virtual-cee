. "$PSScriptRoot\comun.ps1"

$runtime = Join-Path $Local 'tutor-nativo'
$tutor = Join-Path $Root 'tutor-ia'
if (-not (Test-Path (Join-Path $MoodleDir 'config.php'))) {
    throw 'Ejecuta instalar.bat antes de instalar el tutor nativo.'
}

function DescargarVerificado([string]$url, [string]$destino, [string]$sha256) {
    if (Test-Path $destino) {
        if ((Get-FileHash $destino -Algorithm SHA256).Hash -eq $sha256) { return }
    }
    $parcial = "$destino.part"
    & curl.exe -fLsS --retry 2 -o $parcial $url
    if ($LASTEXITCODE -ne 0) { throw "No se pudo descargar $url" }
    VerificarSha256 $parcial $sha256
    Move-Item -LiteralPath $parcial -Destination $destino -Force
}

New-Item -ItemType Directory -Force $runtime, (Join-Path $runtime 'e5'), (Join-Path $runtime 'ollama') | Out-Null
$tar = Join-Path $env:SystemRoot 'System32\tar.exe'
$ollamaDir = Join-Path $runtime 'ollama'
if (-not (Test-Path (Join-Path $ollamaDir 'lib\ollama\llama-server.exe'))) {
    Paso 'Preparando Ollama para Windows (CPU)'
    $zipOllama = Join-Path $Descargas 'ollama-windows-amd64.zip'
    DescargarVerificado 'https://github.com/ollama/ollama/releases/download/v0.34.3/ollama-windows-amd64.zip' $zipOllama '306ce9e81e3491d147f558e60d7a389499f244d10f71859c6e4e899241d1b4ae'
    & $tar -xf $zipOllama -C $ollamaDir --exclude 'lib/ollama/cuda_*' --exclude 'lib/ollama/vulkan'
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo extraer Ollama' }
}

if (-not (Test-Path (Join-Path $Local 'pgsql\share\extension\vector--0.8.6.sql'))) {
    Paso 'Compilando pgvector para el PostgreSQL del campus'
    $vswhere = Join-Path ${env:ProgramFiles(x86)} 'Microsoft Visual Studio\Installer\vswhere.exe'
    if (-not (Test-Path $vswhere)) { throw 'Instala Visual Studio Build Tools con C++ y Windows SDK.' }
    $vs = & $vswhere -latest -products '*' -requires Microsoft.VisualStudio.Component.VC.Tools.x86.x64 -property installationPath
    if (-not $vs) { throw 'Instala Visual Studio Build Tools con C++ y Windows SDK.' }
    $zipVector = Join-Path $Descargas 'pgvector.zip'
    DescargarVerificado 'https://github.com/pgvector/pgvector/archive/refs/tags/v0.8.6.zip' $zipVector 'e93a1567219c9ce523ca16473f6c41cc80e01345b2d91ccdee40b473b7c5dd0a'
    & $tar -xf $zipVector -C $Descargas
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo extraer pgvector' }
    $env:PGROOT = Join-Path $Local 'pgsql'
    $env:CEE_VCVARS = Join-Path $vs 'VC\Auxiliary\Build\vcvars64.bat'
    Push-Location (Join-Path $Descargas 'pgvector-0.8.6')
    try {
        @'
@echo off
call "%CEE_VCVARS%" || exit /b 1
nmake /F Makefile.win install
'@ | Set-Content -LiteralPath 'cee-compilar.cmd' -Encoding ascii
        & '.\cee-compilar.cmd'
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo compilar e instalar pgvector' }
    } finally {
        Pop-Location
    }
}

Paso 'Preparando la API y E5 INT8'
$venv = Join-Path $runtime 'venv'
$python = Join-Path $venv 'Scripts\python.exe'
if (-not (Test-Path $python)) {
    & py -3.14 -m venv $venv
    if ($LASTEXITCODE -ne 0) { throw 'Instala Python 3.14 x64 con el lanzador py.' }
}
& $python -m pip install -r (Join-Path $tutor 'backend\requirements.txt') -r (Join-Path $tutor 'backend\requirements-onnx.txt')
if ($LASTEXITCODE -ne 0) { throw 'No se pudieron instalar las dependencias de Python.' }
$hf = 'https://huggingface.co/intfloat/multilingual-e5-small/resolve/614241f622f53c4eeff9890bdc4f31cfecc418b3/onnx'
DescargarVerificado "$hf/model_qint8_avx512_vnni.onnx" (Join-Path $runtime 'e5\model.onnx') 'dd476dd0c2514e9b9be83aeb3853fac0763e0bdf4a71645407587d77c48a2d88'
DescargarVerificado "$hf/tokenizer.json" (Join-Path $runtime 'e5\tokenizer.json') '0b44a9d7b51c3c62626640cda0e2c2f70fdacdc25bbbd68038369d14ebdf4c39'

Paso 'Compilando el widget de Moodle'
Push-Location (Join-Path $tutor 'frontend')
try {
    & npm.cmd ci
    if ($LASTEXITCODE -ne 0) { throw 'No se pudieron instalar las dependencias de Node.js.' }
    & npm.cmd run build:embebido
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo compilar el widget.' }
} finally {
    Pop-Location
}

Paso 'Preparando la base de datos del tutor'
$credenciales = Join-Path $runtime 'credenciales.json'
if (-not (Test-Path $credenciales)) {
    @{ Moodle = ([guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N'))
       Base = [guid]::NewGuid().ToString('N') } | ConvertTo-Json | Set-Content -LiteralPath $credenciales -Encoding ascii
}
$claves = Get-Content -LiteralPath $credenciales -Raw | ConvertFrom-Json
IniciarPostgres
$env:PGPASSWORD = Get-Content (Join-Path $Local 'db-credenciales.txt') -Raw
function SqlTutor([string[]]$argumentos) {
    & (Join-Path $PgBin 'psql.exe') -w -X -h 127.0.0.1 -p $PgPort -U postgres -v ON_ERROR_STOP=1 @argumentos
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo preparar PostgreSQL para el tutor.' }
}
try {
    if (-not (SqlTutor @('-d', 'postgres', '-Atc', "SELECT 1 FROM pg_roles WHERE rolname='tutor_cee'"))) {
        SqlTutor @('-d', 'postgres', '-c', "CREATE ROLE tutor_cee LOGIN PASSWORD '$($claves.Base)'")
    }
    if (-not (SqlTutor @('-d', 'postgres', '-Atc', "SELECT 1 FROM pg_database WHERE datname='tutor_cee'"))) {
        SqlTutor @('-d', 'postgres', '-c', 'CREATE DATABASE tutor_cee OWNER tutor_cee')
    }
    if (-not (SqlTutor @('-d', 'tutor_cee', '-Atc', "SELECT to_regclass('public.documentos')"))) {
        SqlTutor @('-d', 'tutor_cee', '--single-transaction',
            '-f', (Join-Path $tutor 'infra\db\001_extensiones.sql'),
            '-c', 'SET ROLE tutor_cee',
            '-f', (Join-Path $tutor 'infra\db\002_base_conocimiento.sql'))
    }
} finally {
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
}

New-Item -ItemType File -Force (Join-Path $runtime 'instalado') | Out-Null
Write-Host 'Tutor nativo listo. Ejecuta iniciar.bat para abrir el campus.'
