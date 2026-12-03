param([switch]$Detener)
. "$PSScriptRoot\comun.ps1"

$tutor = Join-Path $Root 'tutor-ia'
$archivoEnv = Join-Path $tutor '.env.ram'
$modelo = 'granite3.3:2b'
$puertoTutor = 18090
$compose = @('compose', '-p', 'tutor-cee-optimizado', '--env-file', $archivoEnv, '-f', 'docker-compose.yml')
$perfilRam = $compose + @('-f', 'docker-compose.cee.yml', '-f', 'docker-compose.ram.yml')

function DockerTutor([string[]]$argumentos) {
    & docker @argumentos
    if ($LASTEXITCODE -ne 0) { throw 'Fallo Docker. Revisa la salida y comprueba que Docker Desktop este iniciado.' }
}

if ($Detener -and -not (Test-Path $archivoEnv)) { return }

Push-Location $tutor
try {
    if ($Detener) {
        DockerTutor ($perfilRam + @('stop'))
        return
    }

    if (-not (Test-Path $archivoEnv)) {
        $clave = [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
        $claveDb = [guid]::NewGuid().ToString('N')
        @"
POSTGRES_PASSWORD=$claveDb
CAMPUS_CLAVE=$clave
CAMPUS_URL=http://host.docker.internal:$WebPort
CAMPUS_HOST=localhost:$WebPort
ORIGENES_PERMITIDOS=["$WwwRoot","http://127.0.0.1:$WebPort"]
LLM_MODELO=$modelo
PUERTO_WEB=$puertoTutor
DIRECCION_WEB=127.0.0.1
PUERTO_API=18000
PUERTO_OLLAMA=18134
"@ | Set-Content -LiteralPath $archivoEnv -Encoding ascii
    }
    $lineaClave = Select-String -LiteralPath $archivoEnv -Pattern '^CAMPUS_CLAVE=([a-f0-9]{64})$'
    if (-not $lineaClave) { throw 'Falta la clave generada en tutor-ia\.env.ram' }
    $clave = $lineaClave.Matches[0].Groups[1].Value

    $tutorLocal = "http://localhost:$puertoTutor"
    ConfigurarTutorMoodle $clave "$tutorLocal/widget/tutor-cee.js" "$tutorLocal/api"

    Paso 'Iniciando el tutor con el perfil de bajo consumo'
    DockerTutor ($perfilRam + @('up', '-d', '--no-deps', 'ollama'))
    $manifiesto = '/root/.ollama/models/manifests/registry.ollama.ai/library/granite3.3/2b'
    & docker @perfilRam exec -T ollama test -s $manifiesto
    if ($LASTEXITCODE -ne 0) {
        DockerTutor ($compose + @('up', '-d', '--no-deps', 'ollama'))
        for ($intento = 0; $intento -lt 30; $intento++) {
            & docker @compose exec -T ollama ollama list 2>$null | Out-Null
            if ($LASTEXITCODE -eq 0) { break }
            Start-Sleep -Seconds 1
        }
        DockerTutor ($compose + @('exec', '-T', 'ollama', 'ollama', 'pull', $modelo))
    }
    DockerTutor ($perfilRam + @('up', '-d', '--wait'))
} finally {
    Pop-Location
}
