param(
    [Parameter(Position = 0)]
    [string]$Message
)

$ErrorActionPreference = "Stop"
Set-Location -Path $PSScriptRoot

if (-not (Test-Path ".git")) {
    Write-Host "This script must sit next to the .git folder." -ForegroundColor Red
    exit 1
}

git add -A

$staged = @(git diff --cached --name-only)

if ($staged.Count -eq 0) {
    Write-Host "No changes to commit." -ForegroundColor Yellow
    git status -sb
    exit 0
}

if ($staged -match '(^|/)\.env$') {
    Write-Host "Refusing to publish: reskyo-backend/.env is staged." -ForegroundColor Red
    Write-Host "Run: git restore --staged reskyo-backend/.env" -ForegroundColor Yellow
    exit 1
}

Write-Host ""
Write-Host ("Changes ({0} file(s)):" -f $staged.Count) -ForegroundColor Cyan
$staged | Select-Object -First 20 | ForEach-Object { Write-Host "  $_" }
if ($staged.Count -gt 20) {
    Write-Host ("  ... and {0} more" -f ($staged.Count - 20))
}
Write-Host ""

if ([string]::IsNullOrWhiteSpace($Message)) {
    $default = "update: " + (Get-Date -Format "yyyy-MM-dd HH:mm")
    $Message = Read-Host ("Commit message [{0}]" -f $default)
    if ([string]::IsNullOrWhiteSpace($Message)) { $Message = $default }
}

git commit -m $Message
if ($LASTEXITCODE -ne 0) {
    Write-Host "Commit failed. Nothing was pushed." -ForegroundColor Red
    exit 1
}

git push
if ($LASTEXITCODE -ne 0) {
    Write-Host ""
    Write-Host "Commit saved locally, but the push failed." -ForegroundColor Yellow
    Write-Host "Check your connection or GitHub sign-in, then run: git push" -ForegroundColor Yellow
    exit 1
}

Write-Host ""
git status -sb
git log --oneline -1
Write-Host "Published to https://github.com/JPJARUYAN/RESKYO" -ForegroundColor Green
