# Stops one BadgeFable test stack started with bin\wp-env-up.ps1.
#
# Usage:
#   powershell -ExecutionPolicy Bypass -File bin\wp-env-stop.ps1 e2

param(
	[ValidateSet( 'e1', 'e2', 'e3', 'e4', 'e5', 'e6', 'e7', 'e9' )]
	[string]$Env = 'e2'
)

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$dir  = Join-Path $root ".wp-env\$Env"

if ( -not ( Test-Path $dir ) ) {
	throw "Environment not found: $dir"
}

Push-Location $dir
try {
	npx --yes @wordpress/env stop
} finally {
	Pop-Location
}

Write-Host "Stopped '$Env'." -ForegroundColor Yellow