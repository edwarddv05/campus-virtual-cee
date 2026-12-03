param([switch]$Detener)
. "$PSScriptRoot\comun.ps1"

$runtime = Join-Path $Local 'tutor-nativo'
$tutor = Join-Path $Root 'tutor-ia'
$python = Join-Path $runtime 'venv\Scripts\python.exe'
$ollama = Join-Path $runtime 'ollama\ollama.exe'
$modelo = 'granite3.3:2b'
$api = 'http://127.0.0.1:18091'

function ProcesoTutor([string]$nombre, [string]$ejecutable) {
    $archivo = Join-Path $runtime "$nombre.pid"
    if (Test-Path $archivo) {
        $idGuardado = Get-Content $archivo
        Get-Process -Id $idGuardado -ErrorAction SilentlyContinue | Where-Object { $_.Path -eq $ejecutable }
    }
}

function EsperarTutor([string]$url, [System.Diagnostics.Process]$proceso) {
    for ($intento = 0; $intento -lt 30 -and -not $proceso.HasExited; $intento++) {
        try {
            return Invoke-RestMethod -Uri $url -TimeoutSec 2
        } catch {
            Start-Sleep -Seconds 1
        }
    }
    throw "El tutor no responde en $url. Revisa los logs en moodle-local\tutor-nativo."
}

$procesoApi = ProcesoTutor 'api' $python
$procesoOllama = ProcesoTutor 'ollama' $ollama
if ($Detener) {
    foreach ($proceso in @($procesoApi, $procesoOllama)) {
        if ($proceso) { & taskkill.exe /PID $proceso.Id /T /F | Out-Null }
    }
    return
}

$claves = Get-Content (Join-Path $runtime 'credenciales.json') -Raw | ConvertFrom-Json
ConfigurarTutorMoodle $claves.Moodle "$api/widget/tutor-cee.js" $api

$env:OLLAMA_HOST = '127.0.0.1:18135'
$env:OLLAMA_MODELS = Join-Path $runtime 'ollama\models'
$env:OLLAMA_NO_CLOUD = '1'
$env:OLLAMA_NUM_PARALLEL = '1'
$env:OLLAMA_MAX_LOADED_MODELS = '1'
$env:OLLAMA_KEEP_ALIVE = '10m'
$env:OLLAMA_CONTEXT_LENGTH = '4096'
$env:OLLAMA_FLASH_ATTENTION = '1'
$env:OLLAMA_KV_CACHE_TYPE = 'q8_0'
$env:OLLAMA_URL = "http://$env:OLLAMA_HOST"
if (-not $procesoOllama) {
    $procesoOllama = Start-Process $ollama -ArgumentList 'serve' -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $runtime 'ollama-salida.log') -RedirectStandardError (Join-Path $runtime 'ollama.log')
    Set-Content -LiteralPath (Join-Path $runtime 'ollama.pid') -Value $procesoOllama.Id
}
$modelos = EsperarTutor "$env:OLLAMA_URL/api/tags" $procesoOllama
if ($modelos.models.name -notcontains $modelo) {
    Paso "Descargando $modelo"
    & $ollama pull $modelo
    if ($LASTEXITCODE -ne 0) { throw "No se pudo descargar $modelo" }
}

if (-not $procesoApi) {
    $env:DATABASE_URL = "postgresql://tutor_cee:$($claves.Base)@127.0.0.1:${PgPort}/tutor_cee"
    $env:CAMPUS_CLAVE = $claves.Moodle
    $env:CAMPUS_URL = "http://127.0.0.1:$WebPort"
    $env:CAMPUS_HOST = "localhost:$WebPort"
    $env:ORIGENES_PERMITIDOS = '["{0}","http://127.0.0.1:{1}"]' -f $WwwRoot, $WebPort
    $env:DIRECTORIO_WIDGET = Join-Path $tutor 'frontend\dist-embebido'
    $env:EMBEDDINGS_PROVEEDOR = 'e5-onnx'
    $env:E5_ONNX_DIR = Join-Path $runtime 'e5'
    $env:TOKENIZERS_PARALLELISM = 'false'
    $env:OPENBLAS_NUM_THREADS = '1'
    $env:PYTHONUTF8 = '1'
    $env:LLM_MODELO = $modelo
    $procesoApi = Start-Process $python -ArgumentList '-m uvicorn app.main:app --host 127.0.0.1 --port 18091' `
        -WorkingDirectory (Join-Path $tutor 'backend') -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $runtime 'api-salida.log') -RedirectStandardError (Join-Path $runtime 'api.log')
    Set-Content -LiteralPath (Join-Path $runtime 'api.pid') -Value $procesoApi.Id
}
$salud = EsperarTutor "$api/salud" $procesoApi
if ($salud.estado -ne 'ok') { throw "El tutor inicio con errores. Revisa moodle-local\tutor-nativo\api.log." }
Write-Host "Tutor nativo disponible en $api"
