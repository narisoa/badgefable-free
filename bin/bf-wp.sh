#!/usr/bin/env bash
# Fast WP-CLI helper for the BadgeFable wp-env lab (Linux / WSL bash).
# Mirror of bin/bf-wp.ps1 : runs `wp ...` inside the already-running wp-env CLI container
# through `docker exec` (a few ms of plumbing) instead of re-spawning `npx @wordpress/env run cli`.
#
# Usage:
#   bash bin/bf-wp.sh plugin list --format=table          # env defaults to e3
#   bash bin/bf-wp.sh e1 plugin list
#   bash bin/bf-wp.sh e3 --skip-plugins option get badgefable
#   bash bin/bf-wp.sh e3 eval 'echo PHP_VERSION;'
#
# First argument is the env (e1..e9) when it matches; otherwise e3.
# --path=/var/www/html is appended when not provided.

set -euo pipefail

ENV="e3"
if [ "$#" -ge 1 ] && [[ "$1" =~ ^e[0-9]+$ ]]; then
	ENV="$1"
	shift
fi

if [ "$#" -eq 0 ]; then
	echo "Usage: bf-wp.sh [env] <wp args...>" >&2
	exit 1
fi

CONTAINER="$(docker ps --filter "name=wp-env-$ENV-" --filter "status=running" --format '{{.Names}}' | grep -- '-cli-1$' | head -n1 || true)"
if [ -z "$CONTAINER" ]; then
	echo "No running CLI container for '$ENV'. Start it: (cd .wp-env/$ENV && npx --yes @wordpress/env start)" >&2
	exit 1
fi

HAS_PATH=0
for a in "$@"; do
	case "$a" in
		--path|--path=*) HAS_PATH=1 ;;
	esac
done

if [ "$HAS_PATH" -eq 1 ]; then
	docker exec "$CONTAINER" wp "$@"
else
	docker exec "$CONTAINER" wp "$@" --path=/var/www/html
fi
