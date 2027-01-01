$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
function Invoke-PharmacyCommand {
    param([string]$Program, [string[]]$Arguments)
    & $Program @Arguments
    if ($LASTEXITCODE -ne 0) { throw "$Program failed. Check the message above." }
}
foreach ($program in @('git','php','composer')) {
    Get-Command $program -ErrorAction Stop | Out-Null
}
if ((git branch --show-current) -ne 'main') { throw 'Please select main first.' }
Invoke-PharmacyCommand composer @('install','--no-interaction','--prefer-dist','--optimize-autoloader')
if (!(Test-Path .env)) {
    $dbUser = Read-Host 'MySQL username (Enter for root)'
    if (!$dbUser) { $dbUser = 'root' }
    $dbPort = Read-Host 'MySQL port (Enter for 3306)'
    if (!$dbPort) { $dbPort = '3306' }
    $secret = Read-Host 'MySQL password (Enter if blank)' -AsSecureString
    $credential = New-Object System.Management.Automation.PSCredential($dbUser,$secret)
    $previousEncoding = $OutputEncoding
    try {
        $OutputEncoding = New-Object System.Text.UTF8Encoding($false)
        $credential.GetNetworkCredential().Password | php setup/database.php $dbUser $dbPort
        if ($LASTEXITCODE -ne 0) { throw 'Database setup failed. Check MySQL and run again.' }
    } finally {
        $OutputEncoding = $previousEncoding
        Remove-Variable secret,credential
    }
}
Invoke-PharmacyCommand php @('artisan','config:clear')
$key = php setup/status.php
if ($LASTEXITCODE -ne 0) { throw 'Check the .env configuration.' }
if ($key -eq 'missing') { Invoke-PharmacyCommand php @('artisan','key:generate') }
Invoke-PharmacyCommand php @('artisan','migrate','--force')
$manager = php setup/status.php --manager
if ($LASTEXITCODE -ne 0) { throw 'Cannot check accounts.' }
if ($manager -eq 'missing') {
    Invoke-PharmacyCommand php @('artisan','staff:add','manager')
    if ((Read-Host 'Load fictional Afghan demo inventory and sales? Type DEMO to add them, or press Enter for a clean start') -ceq 'DEMO') {
        Invoke-PharmacyCommand php @('artisan','db:seed')
    }
}
Invoke-PharmacyCommand php @('artisan','view:clear')
Write-Host 'Open http://127.0.0.1:8085 in your browser. Press Ctrl+C to stop.'
Invoke-PharmacyCommand php @('artisan','serve','--host=127.0.0.1','--port=8085')
