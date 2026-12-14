# Fast WP-CLI helper for the BadgeFable wp-env lab.
#
# Runs `wp <args>` inside the ALREADY-RUNNING wp-env CLI container with
# `docker exec` (≈1 s) instead of `npx @wordpress/env run cli` (≈20 s per call,
# because npx re-spawns a fresh CLI container every time).
#
# Usage:
#   powershell -ExecutionPolicy Bypass -File bin\bf-wp.ps1 plugin list --format=table
#   powershell -ExecutionPolicy Bypass -File bin\bf-wp.ps1 e1 plugin list
#   powershell -ExecutionPolicy Bypass -File bin\bf-wp.ps1 e3 option get woocommerce_custom_orders_table_enabled
#   powershell -ExecutionPolicy Bypass -File bin\bf-wp.ps1 e3 eval "echo PHP_VERSION;"
#   powershell -ExecutionPolicy Bypass -File bin\bf-wp.ps1 e7 --mem=768M wc hpos sync
#
# The FIRST argument is treated as the env (e1..e9) when it matches `e<digits>`;
# otherwise the env defaults to `e3` (the production-target stack).
# An optional `--mem=<val>` token (anywhere before the WP command) runs WP-CLI
# through `php -d memory_limit=<val> /usr/local/bin/wp`, needed for heavy
# WooCommerce operations (hpos sync, option update, Elementor) that otherwise
# hit the CLI default of 128M ("Allowed memory size ... exhausted").
# `--path=/var/www/html` is appended automatically when not provided.

$ErrorActionPreference = 'Stop'

$envName = 'e3'
$wpArgs  = @( $args )
$memory  = $null

if ( $wpArgs.Count -ge 1 -and $wpArgs[0] -match '^e[0-9]+$' ) {
	$envName = $wpArgs[0]
	if ( $wpArgs.Count -gt 1 ) {
		$wpArgs = @( $wpArgs[1..($wpArgs.Count - 1)] )
	} else {
		$wpArgs = @()
	}
}

if ( $wpArgs.Count -ge 1 -and $wpArgs[0] -match '^--mem(?:ory)?=(.+)$' ) {
	$memory = $Matches[1]
	if ( $wpArgs.Count -gt 1 ) {
		$wpArgs = @( $wpArgs[1..($wpArgs.Count - 1)] )
	} else {
		$wpArgs = @()
	}
}

if ( $wpArgs.Count -eq 0 ) {
	throw 'No WP-CLI arguments given. Example: bin\bf-wp.ps1 e3 plugin list'
}

$container = docker ps --filter "name=wp-env-$envName-" --filter "status=running" --format '{{.Names}}' |
	Where-Object { $_ -match '-cli-1$' } |
	Select-Object -First 1

if ( -not $container ) {
	throw "No running CLI container for env '$envName'. Start it with: bin\wp-env-up.ps1 $envName"
}

$hasPath = @( $wpArgs | Where-Object { $_ -eq '--path' -or $_ -like '--path=*' } ).Count -gt 0

if ( $hasPath ) {
	$full = $wpArgs
} else {
	$full = $wpArgs + '--path=/var/www/html'
}

if ( $memory ) {
	docker exec $container php -d "memory_limit=$memory" /usr/local/bin/wp @full
} else {
	docker exec $container wp @full
}
