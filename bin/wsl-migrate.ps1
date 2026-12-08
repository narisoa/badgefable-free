# Migration BadgeFable vers WSL2 (ext4) — orchestrateur Windows.
#
# Objectif : copier le repo dans le système de fichiers Linux (ext4) de la distro WSL pour
# passer de ~60-85 % (projet sur C:/D:) à ~93-99 % de perf Docker/wp-env (cf. 08 §9.4).
#
# Usage :
#   powershell -ExecutionPolicy Bypass -File bin\wsl-migrate.ps1
#   powershell -ExecutionPolicy Bypass -File bin\wsl-migrate.ps1 -Distro Ubuntu
#   powershell -ExecutionPolicy Bypass -File bin\wsl-migrate.ps1 -Target /home/me/projects/badgefable
#
# Prérequis :
#   - une distro WSL (Ubuntu) : wsl --install -d Ubuntu
#   - Docker Desktop avec « WSL Integration » activée pour cette distro
#   - Node LTS installé DANS la distro (pour npx @wordpress/env)

param(
	[string]$Distro = '',
	[string]$Target = ''
)

$ErrorActionPreference = 'Stop'

$repo = Split-Path -Parent $PSScriptRoot

# Distros WSL hors 'docker-desktop'
$distros = @( (wsl -l -q) 2>$null |
	ForEach-Object { ($_ -replace "`0", '').Trim() } |
	Where-Object { $_ -and $_ -ne 'docker-desktop' } )

if ( -not $Distro ) {
	if ( $distros.Count -eq 0 ) {
		Write-Host 'Aucune distro WSL utilisable (seul "docker-desktop" présent).' -ForegroundColor Yellow
		Write-Host 'Installe Ubuntu, puis relance :' -ForegroundColor Yellow
		Write-Host '  wsl --install -d Ubuntu' -ForegroundColor Cyan
		exit 1
	}
	$Distro = $distros[0]
}

Write-Host "Distro WSL : $Distro" -ForegroundColor Green

# D:\a\b  ->  /mnt/d/a/b
if ( $repo -notmatch '^[A-Za-z]:\\' ) {
	throw "Chemin Windows inattendu : $repo"
}
$srcWsl = '/mnt/' + $repo.Substring(0, 1).ToLower() + ( $repo.Substring(2) -replace '\\', '/' )

$script = "$srcWsl/bin/wsl-migrate.sh"

Write-Host "Repo Windows : $repo" -ForegroundColor DarkGray
Write-Host "Repo (WSL)   : $srcWsl" -ForegroundColor DarkGray

$wslArgs = @( '-d', $Distro, 'bash', $script, $srcWsl )
if ( $Target ) { $wslArgs += $Target }

& wsl @wslArgs
exit $LASTEXITCODE
