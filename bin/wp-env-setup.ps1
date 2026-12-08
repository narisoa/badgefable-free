# Applies the per-environment post-start settings for the BadgeFable lab.
#
# One wp-env stack is just "WordPress + WooCommerce + PHP": the extra axes
# (multisite, themes/builders, HPOS/checkout modes, Freemius sandbox) are
# toggled *after* `bin\wp-env-up.ps1 <env>`.
#
# Usage:
#   powershell -ExecutionPolicy Bypass -File bin\wp-env-setup.ps1 e7
#
# Requires: the target env already started with bin\wp-env-up.ps1.

param(
	[ValidateSet( 'e5', 'e6', 'e7', 'e9' )]
	[string]$Env
)

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$dir  = Join-Path $root ".wp-env\$Env"

if ( -not ( Test-Path $dir ) ) {
	throw "Environment not found: $dir"
}

function Invoke-WpCli {
	param( [string[]]$WpArgs )
	Write-Host "  wp $($WpArgs -join ' ')" -ForegroundColor DarkGray
	npx --yes @wordpress/env run cli wp @WpArgs
}

Push-Location $dir
try {
	switch ( $Env ) {
		'e5' {
			# Multisite: convert the single-site install, then add a sub-site.
			Invoke-WpCli @('core', 'multisite-convert', '--title=BadgeFable Multisite')
			Invoke-WpCli @('site', 'create', '--slug=second', '--title=Second site')
			Write-Host 'Multisite ready: network admin at /wp-admin/network/' -ForegroundColor Green
		}
		'e6' {
			# Themes & builders: activate each theme to check the loop/single hooks.
			Invoke-WpCli @('theme', 'activate', 'blocksy')
			Write-Host 'Blocksy active. Then try: wp theme activate hello-elementor' -ForegroundColor Green
		}
		'e7' {
			# WooCommerce modes: HPOS on + a blocks checkout page + a classic one.
			Invoke-WpCli @('option', 'update', 'woocommerce_custom_orders_table_enabled', 'yes')
			Invoke-WpCli @('option', 'update', 'woocommerce_feature_custom_order_tables_enabled', 'yes')
			Invoke-WpCli @('post', 'create', '--post_type=page', '--post_title=Checkout (blocks)', '--post_status=publish', '--post_content=<!-- wp:woocommerce/checkout -->')
			Invoke-WpCli @('post', 'create', '--post_type=page', '--post_title=Checkout (classic)', '--post_status=publish', '--post_content=[woocommerce_checkout]')
			Write-Host 'HPOS enabled. Toggle back: wp option update woocommerce_custom_orders_table_enabled no' -ForegroundColor Green
		}
		'e9' {
			# Freemius: nothing to configure here. Sandbox mode is per-request.
			$port = 8809
			Write-Host "Open the sandbox dashboard: http://localhost:$port/wp-admin/admin.php?page=badgefable&fs_sandbox=1" -ForegroundColor Green
		}
	}
} finally {
	Pop-Location
}
