# Provisions a BadgeFable test site inside Laragon (no Docker).
#
# Usage:
#   powershell -ExecutionPolicy Bypass -File bin\lab-up.ps1 e2
#
# Creates C:\laragon\www\lab-<env> served by Laragon at http://lab-<env>.test
# with WordPress + WooCommerce at pinned versions and the plugin linked (junction).
#
# Note: Laragon serves every site with its active PHP version. WP/WC versions are
# pinned per env; PHP-version isolation is done with wp-env (Docker) instead.

param(
	[ValidateSet( 'e1', 'e2', 'e3', 'e4' )]
	[string]$Env = 'e2'
)

$ErrorActionPreference = 'Stop'

$laragon   = 'C:\laragon'
$www       = Join-Path $laragon 'www'
$mysqlExe  = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe'
$dbUser    = 'ddroot'
$dbPass    = 'ddroot'
$dbHost    = 'localhost'
$repoRoot  = Split-Path -Parent $PSScriptRoot
$site      = "lab-$Env"
$path      = Join-Path $www $site
$dbName    = "lab_$Env"

# Per-env stack: WordPress version ('' = latest), WooCommerce version ('' = latest), Laragon PHP folder.
$stacks = @{
	e1 = @{ wp = '6.8'; wc = '10.3.6'; php = 'php-7.4.32-Win32-vc15-x64' }
	e2 = @{ wp = '';    wc = '11.3.1'; php = 'php-8.3.30-Win32-vs16-x64' }
	e3 = @{ wp = '';    wc = '11.3.1'; php = 'php-8.4.24-Win32-vs17-x64' }
	e4 = @{ wp = '';    wc = '';       php = 'php-8.4.24-Win32-vs17-x64' }
}

$stack = $stacks[$Env]
$php   = Join-Path $laragon "bin\php\$($stack.php)\php.exe"

if ( -not ( Test-Path $php ) ) {
	throw "PHP not found: $php"
}
if ( -not ( Test-Path $mysqlExe ) ) {
	throw "mysql.exe not found: $mysqlExe"
}

# WP-CLI (downloaded once, git-ignored).
$wpcli = Join-Path $repoRoot 'bin\wp-cli.phar'
if ( -not ( Test-Path $wpcli ) ) {
	Write-Host 'Downloading wp-cli.phar ...' -ForegroundColor Cyan
	Invoke-WebRequest -UseBasicParsing 'https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar' -OutFile $wpcli
}

function WP {
	param( [Parameter( ValueFromRemainingArguments = $true )]$a )
	& $php $wpcli @a "--path=$path"
}

Write-Host "== $site  (WP='$($stack.wp)'  WC='$($stack.wc)') ==" -ForegroundColor Cyan

New-Item -ItemType Directory -Path $path -Force | Out-Null

# 1) WordPress core.
if ( -not ( Test-Path ( Join-Path $path 'wp-load.php' ) ) ) {
	if ( '' -ne $stack.wp ) { WP core download "--version=$($stack.wp)" } else { WP core download }
}

# 2) Database.
& $mysqlExe "-u$dbUser" "-p$dbPass" "-h$dbHost" -e "CREATE DATABASE IF NOT EXISTS $dbName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if ( $LASTEXITCODE -ne 0 ) { throw "Could not create database $dbName" }

# 3) wp-config.
if ( -not ( Test-Path ( Join-Path $path 'wp-config.php' ) ) ) {
	WP config create "--dbname=$dbName" "--dbuser=$dbUser" "--dbpass=$dbPass" "--dbhost=$dbHost" --skip-check
	WP config set WP_DEBUG true --raw
	WP config set WP_DEBUG_LOG true --raw
}

# 4) Core install.
$isInstalled = $false
try { & $php $wpcli core is-installed "--path=$path" 2>$null; $isInstalled = ( $LASTEXITCODE -eq 0 ) } catch { $isInstalled = $false }
if ( -not $isInstalled ) {
	WP core install "--url=http://$site.test" "--title=BadgeFable Lab $Env" --admin_user=admin --admin_password=password --admin_email="lab-$Env@i-naridigit.test"
}

# 5) WooCommerce.
if ( -not ( Test-Path ( Join-Path $path 'wp-content\plugins\woocommerce' ) ) ) {
	if ( '' -ne $stack.wc ) { WP plugin install woocommerce "--version=$($stack.wc)" --activate } else { WP plugin install woocommerce --activate }
} else {
	WP plugin activate woocommerce
}

# 6) BadgeFable (directory junction -> repo).
$pluginLink = Join-Path $path 'wp-content\plugins\badgefable'
if ( -not ( Test-Path $pluginLink ) ) {
	New-Item -ItemType Junction -Path $pluginLink -Target $repoRoot | Out-Null
}
WP plugin activate badgefable

Write-Host ''
Write-Host "Ready : http://$site.test" -ForegroundColor Green
Write-Host "Admin : http://$site.test/wp-admin/  (admin / password)" -ForegroundColor Green
