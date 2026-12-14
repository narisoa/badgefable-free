# Starts-or-REUSES an existing BadgeFable wp-env Docker stack and validates it
# WITHOUT recreating containers or re-downloading WordPress/WooCommerce.
#
# Principles (see 08-compatibilite-environnements-tests.md §2.6):
#   - Use what is already in place: the stack is started with `docker start`
#     on its existing containers (≈ seconds, no rebuild / no core download).
#   - Never destroy / prune while you still need the environments.
#   - Free resources: only ONE environment should run at a time (MariaDB is the
#     bottleneck); stop the others first.
#   - "Error-free" = plugin active, WooCommerce compatible (HPOS + blocks),
#     badges rendered, and debug.log WITHOUT any BadgeFable / PHP fatal entry.
#
# Usage:
#   powershell -ExecutionPolicy Bypass -File bin\wp-env-test.ps1 e3
#   powershell -ExecutionPolicy Bypass -File bin\wp-env-test.ps1 e1 -SkipHttp
#   powershell -ExecutionPolicy Bypass -File bin\wp-env-test.ps1 e3 -HttpTimeoutSec 420
#
# Exit code: 0 = PASS, 1 = FAIL.

param(
	[ValidateSet( 'e1', 'e2', 'e3', 'e4', 'e5', 'e6', 'e7', 'e9' )]
	[string]$Env = 'e3',
	[string]$Port,
	[switch]$SkipHttp,
	[int]$HttpTimeoutSec = 300,
	[switch]$StopOthers
)

$ErrorActionPreference = 'Continue'

$ports = @{ e1 = 8801; e2 = 8802; e3 = 8803; e4 = 8804; e5 = 8805; e6 = 8806; e7 = 8807; e9 = 8809 }
if ( -not $Port ) { $Port = [string]$ports[$Env] }

function Ok( [string]$m )   { Write-Host "[ OK ] $m" -ForegroundColor Green }
function Warn( [string]$m ) { Write-Host "[WARN] $m" -ForegroundColor Yellow }
function Bad( [string]$m )  { Write-Host "[FAIL] $m" -ForegroundColor Red }
function Info( [string]$m ) { Write-Host "[ .. ] $m" -ForegroundColor Cyan }
function Die( [string]$m )  { Bad $m; exit 1 }

# ---------------------------------------------------------------------------
# 1) Only reuse containers that already exist (never create / never download).
# ---------------------------------------------------------------------------
$all = @( docker ps -a --filter "name=wp-env-$Env-" --format '{{.Names}}' 2>$null )
if ( $all.Count -eq 0 ) {
	Die "Aucun conteneur pour '$Env'. Créer UNE seule fois : bin\wp-env-up.ps1 $Env (puis ne jamais 'destroy')."
}

$mysql = @( $all | Where-Object { $_ -match '-mysql-1$' } )[0]
$wp    = @( $all | Where-Object { $_ -match '-wordpress-1$' } )[0]
$cli   = @( $all | Where-Object { $_ -match '-cli-1$' } )[0]
if ( -not $mysql -or -not $wp -or -not $cli ) {
	Die "Conteneurs incomplets pour $Env : $($all -join ', ')"
}

# Optional: free CPU by stopping the OTHER environments first.
if ( $StopOthers ) {
	$others = @( docker ps --format '{{.Names}}' | Where-Object { $_ -match '^wp-env-(e[0-9]+)-' -and $_ -notmatch "^wp-env-$Env-" } )
	if ( $others.Count -gt 0 ) {
		Info "Arrêt des autres environnements : $($others -join ', ')"
		docker stop @others | Out-Null
	}
}

# ---------------------------------------------------------------------------
# 2) Start-or-reuse: start mysql, wait healthy, then wordpress + cli.
# ---------------------------------------------------------------------------
Info "Démarrage (réutilisation) de $Env sur le port $Port ..."
docker start $mysql | Out-Null
$deadline = (Get-Date).AddSeconds(90)
while ( (Get-Date) -lt $deadline ) {
	$health = ( docker inspect --format '{{if .State.Health}}{{.State.Health.Status}}{{end}}' $mysql 2>$null )
	if ( -not $health -or $health -eq 'healthy' ) { break }
	Start-Sleep -Seconds 2
}
docker start $wp $cli | Out-Null

# ---------------------------------------------------------------------------
# 3) Idempotent runtime hardening (persisted in the container layer):
#    raise PHP limits (slow local DB) and purge stuck Apache workers.
# ---------------------------------------------------------------------------
docker exec $wp sh -c "printf 'max_execution_time=300\nmemory_limit=512M\n' > /usr/local/etc/php/conf.d/zzz-bf.ini" | Out-Null
docker restart $wp | Out-Null
Start-Sleep -Seconds 6
docker exec $wp truncate -s 0 /var/www/html/wp-content/debug.log 2>$null | Out-Null

# ---------------------------------------------------------------------------
# 4) Validation via WP-CLI (fast, robust — no Apache/HTTP dependency).
# ---------------------------------------------------------------------------
$tmpDir = Join-Path ([System.IO.Path]::GetTempPath()) 'badgefable-envtest'
New-Item -ItemType Directory -Force -Path $tmpDir | Out-Null
$phpFile = Join-Path $tmpDir 'bf-validate.php'
$php = @'
<?php
$out = array();
$out['core'] = get_bloginfo( 'version' );
$out['wc'] = defined( 'WC_VERSION' ) ? WC_VERSION : '';
$active = (array) get_option( 'active_plugins', array() );
$out['badgefable_active'] = in_array( 'badgefable/badgefable.php', $active, true ) ? '1' : '0';
$out['woocommerce_active'] = in_array( 'woocommerce/woocommerce.php', $active, true ) ? '1' : '0';
$plugin_file = WP_PLUGIN_DIR . '/badgefable/badgefable.php';
if ( file_exists( $plugin_file ) && ! function_exists( 'get_plugin_data' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$out['version'] = file_exists( $plugin_file ) ? get_plugin_data( $plugin_file, false, false )['Version'] : '';
if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
	$f = \Automattic\WooCommerce\Utilities\FeaturesUtil::get_compatible_features_for_plugin( 'badgefable/badgefable.php' );
	$ok = in_array( 'custom_order_tables', $f['compatible'], true )
		&& in_array( 'cart_checkout_blocks', $f['compatible'], true )
		&& empty( $f['incompatible'] );
	$out['compat_ok'] = $ok ? '1' : '0';
} else {
	$out['compat_ok'] = '?';
}
$out['products'] = (int) wp_count_posts( 'product' )->publish;
$out['badges'] = substr_count( do_shortcode( '[products limit="10"]' ), 'badgefable-badge' );
$out['errors'] = '';
foreach ( $out as $k => $v ) {
	echo $k . '=' . $v . "\n";
}
'@
Set-Content -LiteralPath $phpFile -Value $php -Encoding UTF8
# Strip a potential UTF-8 BOM (php would echo it before headers).
$bytes = [System.IO.File]::ReadAllBytes( $phpFile )
if ( $bytes.Length -ge 3 -and $bytes[0] -eq 0xEF -and $bytes[1] -eq 0xBB -and $bytes[2] -eq 0xBF ) {
	[System.IO.File]::WriteAllBytes( $phpFile, $bytes[3..($bytes.Length - 1)] )
}

docker cp $phpFile "${cli}:/tmp/bf-validate.php" | Out-Null
Info "Validation WP-CLI (peut durer plusieurs minutes sur une machine lente) ..."
$raw = @( docker exec $cli php -d memory_limit=768M /usr/local/bin/wp eval-file /tmp/bf-validate.php --path=/var/www/html 2>&1 )
$data = @{}
foreach ( $line in $raw ) {
	if ( $line -match '^([a-z_]+)=(.*)$' ) { $data[$Matches[1]] = $Matches[2] }
}
if ( $data.Count -eq 0 ) {
	Die "WP-CLI n'a rien renvoyé (bootstrap en échec) : $($raw -join ' | ')"
}

$failed = @()
if ( $data['badgefable_active'] -ne '1' ) { $failed += 'BadgeFable inactif' }
if ( $data['woocommerce_active'] -ne '1' ) { $failed += 'WooCommerce inactif' }
if ( $data['compat_ok'] -eq '0' ) { $failed += 'compatibilité Woo (HPOS/blocs) NON déclarée' }
if ( [int]$data['badges'] -le 0 -and [int]$data['products'] -gt 0 ) { $failed += 'aucune badge rendue (catalogue non vide)' }

Ok "WP $($data['core']) · WC $($data['wc']) · BadgeFable v$($data['version'])"
Ok "compat Woo HPOS+blocs = $($data['compat_ok']) · produits = $($data['products']) · badges rendues = $($data['badges'])"
if ( [int]$data['badges'] -le 0 -and [int]$data['products'] -eq 0 ) {
	Warn "catalogue vide (0 produit) : le rendu de badge n'est pas applicable ici (validé sur E1/E2/E3)"
}

# ---------------------------------------------------------------------------
# 5) (Optional) HTTP smoke test — slow machines need a long timeout.
# ---------------------------------------------------------------------------
if ( -not $SkipHttp ) {
	Info "Test HTTP /shop/ (timeout ${HttpTimeoutSec}s) ..."
	$code = ( docker exec $cli curl --max-time $HttpTimeoutSec -s -H "Host: localhost:$Port" "http://wordpress/shop/" -o /tmp/shop-bf.html -w '%{http_code}' 2>$null )
	if ( $code -ne '200' ) {
		$failed += "HTTP /shop/ = $code (machine lente ? relancer; ou -SkipHttp)"
} else {
		$hb = @( docker exec $cli grep -o badgefable-badge /tmp/shop-bf.html 2>$null ).Count
		Ok "HTTP /shop/ = 200 · badges dans le HTML = $hb"
	}
}

# ---------------------------------------------------------------------------
# 6) debug.log must be free of any BadgeFable / fatal entry.
# ---------------------------------------------------------------------------
$logLines = @( docker exec $wp cat /var/www/html/wp-content/debug.log 2>$null )
$strayLines = @( $logLines | Where-Object { $_ -match 'badgefable' -or $_ -match 'PHP Fatal error' } )
if ( $strayLines.Count -gt 0 ) {
	$failed += "debug.log contient $($strayLines.Count) ligne(s) BadgeFable/Fatal : $($strayLines[-1])"
} else {
	Ok "debug.log propre (aucune entrée BadgeFable/Fatal)"
}

# ---------------------------------------------------------------------------
# 7) Verdict.
# ---------------------------------------------------------------------------
Write-Host ''
if ( $failed.Count -gt 0 ) {
	foreach ( $f in $failed ) { Bad $f }
	Write-Host "RÉSULTAT : FAIL ($Env)" -ForegroundColor Red
	exit 1
}
$verdict = 'RESULTAT : PASS - ' + $Env + ' (' + $data['core'] + ' / WC ' + $data['wc'] + ') sans erreur'
Write-Host $verdict -ForegroundColor Green
exit 0