# Usage (من مجلد المشروع):
#   .\scripts\publish-to-github.ps1 -RepoUrl "https://github.com/YOUR_USER/YOUR_REPO.git"
param(
    [Parameter(Mandatory = $true)]
    [string] $RepoUrl
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

Set-Location (Split-Path -Parent $PSScriptRoot)

if (-not (git rev-parse --is-inside-work-tree 2>$null)) {
    Write-Error "Not a git repository."
}

$existing = git remote get-url origin 2>$null
if ($LASTEXITCODE -eq 0) {
    Write-Host "Remote 'origin' already exists: $existing"
    Write-Host "To replace: git remote remove origin"
    exit 1
}

git remote add origin $RepoUrl
git push -u origin main
Write-Host "Done. Check your repo on GitHub."
