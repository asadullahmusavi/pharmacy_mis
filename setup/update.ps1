param([string]$ProjectPath = (Split-Path -Parent $PSScriptRoot), [ValidateRange(1024,65535)][int]$Port = 5000)
$ErrorActionPreference = 'Stop'
$repo = 'https://github.com/asadullahmusavi/pharmacy_mis.git'
Get-Command git -ErrorAction Stop | Out-Null
if (!(Test-Path -LiteralPath $ProjectPath)) {
    git clone --branch main --single-branch $repo $ProjectPath
    if ($LASTEXITCODE -ne 0) { throw 'Clone failed.' }
}
Set-Location -LiteralPath $ProjectPath
$origin = git remote get-url origin
if ($LASTEXITCODE -ne 0 -or $origin -notmatch '^(https://github\.com/|git@github\.com:)asadullahmusavi/pharmacy_mis(\.git)?$') {
    throw 'This folder is not the expected Pharmacy MIS repository.'
}
if ((git branch --show-current) -ne 'main') { throw 'Select main first; no branch was changed.' }
$dirty = git status --porcelain
if ($LASTEXITCODE -ne 0 -or $dirty) { throw 'Save your local changes first. Nothing was reset or stashed.' }
# Do not replace files underneath a running local server. Never terminate it automatically.
$listeners = [System.Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners()
if ($listeners | Where-Object { $_.Port -eq $Port }) {
    throw "Port $Port is in use. Stop the previous server with Ctrl+C before updating; no process was killed."
}
git fetch origin main
if ($LASTEXITCODE -ne 0) { throw 'Fetch failed.' }
git merge --ff-only origin/main
if ($LASTEXITCODE -ne 0) { throw 'Fast-forward update failed. Resolve local commits without force-resetting.' }
if ((git rev-parse HEAD) -ne (git rev-parse origin/main)) { throw 'Local main has additional commits. Review them before updating the database.' }
& powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start-Pharmacy.ps1 -Port $Port
if ($LASTEXITCODE -ne 0) { throw 'Pharmacy startup failed. Review the preceding error.' }
