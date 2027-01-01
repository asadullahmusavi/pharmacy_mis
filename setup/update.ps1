$ErrorActionPreference = 'Stop'
$folder = 'D:\pharmacy_mis'
$repo = 'https://github.com/asadullahmusavi/pharmacy_mis.git'
if (!(Test-Path $folder)) {
    git clone --branch main --single-branch $repo $folder
    if ($LASTEXITCODE -ne 0) { throw 'Clone failed.' }
}
Set-Location $folder
if (!(Test-Path .git) -or (git remote get-url origin) -ne $repo -or (git branch --show-current) -ne 'main') {
    throw 'Check the folder, repository origin and main branch.'
}
if (git status --porcelain) { throw 'Save your local changes first.' }
git pull --ff-only origin main
if ($LASTEXITCODE -ne 0) { throw 'Update failed.' }
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Start-Pharmacy.ps1
