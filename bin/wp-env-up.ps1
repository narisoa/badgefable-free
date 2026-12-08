# Starts one BadgeFable test stack with wp-env (Docker) and prints the URL.
#
# Usage:
#   powershell -ExecutionPolicy Bypass -File bin\wp-env-up.ps1 e2
#
# Requires: Docker Desktop running, Node/npm.
# Each env lives in its own folder (.wp-env/e1..e4) so several can run at once
# on distinct ports.

param(
	[ValidateSet( 'e1', 'e2', 'e3', 'e4', 'e5', 'e6', 'e7', 'e9' )]
	[string]$Env = 'e2'
)

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$dir  = Join-Path $root ".wp-env\$Env"

if ( -not ( Test-Path ( Join-Path $dir '.wp-env.json' ) ) ) {
	throw "Config not found: $dir\.wp-env.json"
}

$ports = @{ e1 = 8801; e2 = 8802; e3 = 8803; e4 = 8804; e5 = 8805; e6 = 8806; e7 = 8807; e9 = 8809 }
$port  = $ports[$Env]

Write-Host "Starting wp-env '$Env' on port $port ..." -ForegroundColor Cyan

Push-Location $dir
try {
	npx --yes @wordpress/env start
} finally {
	Pop-Location
}

Write-Host ''
Write-Host "WordPress : http://localhost:$port" -ForegroundColor Green
Write-Host "Admin     : http://localhost:$port/wp-admin/  (admin / password)" -ForegroundColor Green
Write-Host "Stop      : powershell -ExecutionPolicy Bypass -File bin\wp-env-stop.ps1 $Env"