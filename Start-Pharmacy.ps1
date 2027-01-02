param([switch]$Demo, [ValidateRange(1024,65535)][int]$Port = 5000)
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
function Invoke-PharmacyCommand {
    param([string]$Program, [string[]]$Arguments)
    & $Program @Arguments
    if ($LASTEXITCODE -ne 0) { throw "$Program failed. Check the message above." }
}
foreach ($program in @('git','php')) { Get-Command $program -ErrorAction Stop | Out-Null }
if ((git branch --show-current) -ne 'main') { throw 'Please select main first.' }
$listeners = [System.Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners()
if ($listeners | Where-Object { $_.Port -eq $Port }) {
    throw "Port $Port is already occupied. Stop the relevant server yourself; no process was killed."
}
# Fail before installing packages or changing the database when PHP is incomplete.
$phpVersion = & php -r 'echo PHP_VERSION;'
if ($LASTEXITCODE -ne 0 -or [version]($phpVersion -replace '-.*$','') -lt [version]'8.2.0') {
    throw 'PHP 8.2 or newer is required. Check which PHP executable is on PATH.'
}
$phpModules = @(& php -m)
if ($LASTEXITCODE -ne 0) { throw 'Cannot inspect PHP extensions. Run php --ini to check your configuration.' }
$missingModules = @('pdo_mysql','mbstring','openssl','dom','xml','fileinfo','zip') | Where-Object { $phpModules -notcontains $_ }
if ($missingModules) {
    throw ('Enable these PHP extensions before starting: ' + ($missingModules -join ', ') + '. Run php --ini to locate the active php.ini.')
}
if ($phpModules -notcontains 'gd') { Write-Warning 'PHP GD is missing. Logo upload needs GD; other template functions remain available.' }
$install = @('install','--no-interaction','--prefer-dist','--optimize-autoloader')
if (Get-Command composer -CommandType Application -ErrorAction SilentlyContinue) {
    Invoke-PharmacyCommand composer $install
} else {
    $tools = Join-Path $env:LOCALAPPDATA 'PharmacyMIS'
    [void][IO.Directory]::CreateDirectory($tools)
    $phar = Join-Path $tools 'composer-2.11.4.phar'
    $digest = '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de'
    if (!(Test-Path -LiteralPath $phar) -or (Get-FileHash -LiteralPath $phar -Algorithm SHA256).Hash -ne $digest) {
        Write-Host 'Downloading Composer for Pharmacy MIS...'
        [Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
        $temp = Join-Path $tools ([IO.Path]::GetRandomFileName())
        try {
            Invoke-WebRequest -UseBasicParsing -Uri 'https://getcomposer.org/download/2.11.4/composer.phar' -OutFile $temp
            if ((Get-FileHash -LiteralPath $temp -Algorithm SHA256).Hash -ne $digest) { throw 'Composer checksum failed. Download discarded.' }
            Move-Item -LiteralPath $temp -Destination $phar -Force
        } finally {
            if (Test-Path -LiteralPath $temp) { Remove-Item -LiteralPath $temp }
        }
    }
    Invoke-PharmacyCommand php (@($phar) + $install)
}
if (!(Test-Path .env)) { Invoke-PharmacyCommand php @('setup/database.php') }
$env:APP_URL = "http://127.0.0.1:$Port"
Invoke-PharmacyCommand php @('artisan','config:clear')
$key = php setup/status.php
if ($LASTEXITCODE -ne 0) { throw 'Check the .env configuration.' }
if ($key -eq 'missing') { Invoke-PharmacyCommand php @('artisan','key:generate') }
Write-Warning 'Before upgrading a live register, preserve a verified database backup and its matching .env. Existing data is not reset.'
Invoke-PharmacyCommand php @('artisan','down','--retry=30')
Invoke-PharmacyCommand php @('artisan','migrate','--force')
$manager = php setup/status.php --manager
if ($LASTEXITCODE -ne 0) { throw 'Cannot check accounts. Application remains in maintenance mode.' }
if ($manager -eq 'missing') {
    Invoke-PharmacyCommand php @('setup/status.php','--create-manager')
    if ($Demo) { Invoke-PharmacyCommand php @('artisan','db:seed','--no-interaction') }
}
# Optional presentation assets. A network/font failure must not keep the pharmacy offline.
# The installer verifies pinned upstream fonts and reuses existing valid local copies.
try {
    & php artisan rx:fonts
    if ($LASTEXITCODE -ne 0) {
        Write-Warning 'One or more prescription fonts were not installed. Preview identifies missing fonts. Retry later with: php artisan rx:fonts'
    }
} catch {
    Write-Warning 'Optional font setup failed. Retry from this project with: php artisan rx:fonts'
}
Invoke-PharmacyCommand php @('artisan','view:cache')
Invoke-PharmacyCommand php @('artisan','up')
Write-Host "Open http://127.0.0.1:$Port in your browser. Press Ctrl+C to stop."
Invoke-PharmacyCommand php @('artisan','serve','--no-reload','--host=127.0.0.1',"--port=$Port")
