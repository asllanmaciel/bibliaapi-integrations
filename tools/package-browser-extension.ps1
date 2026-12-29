param(
    [string] $Version = "0.1.0"
)

$ErrorActionPreference = "Stop"

$root = Split-Path -Parent $PSScriptRoot
$source = Join-Path $root "browser-extension"
$dist = Join-Path $root "dist"
$stagingRoot = Join-Path $dist "browser-extension"
$stagingExtension = Join-Path $stagingRoot "bibliaapi-browser-extension"
$zip = Join-Path $dist "bibliaapi-browser-extension-$Version.zip"

$requiredFiles = @(
    "manifest.json",
    "newtab.html",
    "icons\icon-16.png",
    "icons\icon-32.png",
    "icons\icon-48.png",
    "icons\icon-128.png",
    "src\newtab.css",
    "src\newtab.js"
)

if (-not (Test-Path $source)) {
    throw "Extensao nao encontrada em $source"
}

foreach ($file in $requiredFiles) {
    $path = Join-Path $source $file

    if (-not (Test-Path $path)) {
        throw "Arquivo obrigatorio ausente: $file"
    }
}

$manifestPath = Join-Path $source "manifest.json"
$manifest = Get-Content $manifestPath -Raw | ConvertFrom-Json

if ($manifest.manifest_version -ne 3) {
    throw "manifest.json precisa usar Manifest V3"
}

if ($manifest.version -ne $Version) {
    throw "Versao do manifest ($($manifest.version)) difere da versao do pacote ($Version)"
}

if (Test-Path $stagingRoot) {
    Remove-Item -LiteralPath $stagingRoot -Recurse -Force
}

if (-not (Test-Path $dist)) {
    New-Item -ItemType Directory -Path $dist | Out-Null
}

New-Item -ItemType Directory -Path $stagingExtension | Out-Null
Copy-Item -Path (Join-Path $source "*") -Destination $stagingExtension -Recurse

if (Test-Path $zip) {
    Remove-Item -LiteralPath $zip -Force
}

# O manifest precisa ficar na raiz do ZIP para upload nas lojas.
Compress-Archive -Path (Join-Path $stagingExtension "*") -DestinationPath $zip -Force
Remove-Item -LiteralPath $stagingRoot -Recurse -Force

Write-Host "Pacote criado em $zip"
