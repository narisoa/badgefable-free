#!/usr/bin/env bash
# Migrate the BadgeFable plugin repo into the WSL2 ext4 filesystem for fast Docker/wp-env runs.
#
# Why: Docker Desktop + project on C:/D: = 60-85% of native Linux perf; project inside the WSL2
# distro (ext4) = 93-99%. This clones the Windows working copy into ~/projects and reinstalls deps.
#
# Run from Windows via bin\wsl-migrate.ps1, or directly inside WSL:
#   bash /mnt/d/.../project\ badgefable/badgefable/bin/wsl-migrate.sh "/mnt/d/.../badgefable" "$HOME/projects/badgefable"
#
# Arguments:
#   $1  source repo dir (Windows path seen by WSL, e.g. /mnt/d/.../badgefable)  [required]
#   $2  destination dir inside Linux (default: $HOME/projects/badgefable)

set -euo pipefail

SRC="${1:-}"
DEST="${2:-$HOME/projects/badgefable}"

if [ -z "$SRC" ] || [ ! -d "$SRC" ]; then
	echo "Source repo not found: '$SRC'" >&2
	echo "Usage: wsl-migrate.sh <source-repo-dir> [dest-dir]" >&2
	exit 1
fi

case "$DEST" in
	/mnt/*) echo "!! Destination '$DEST' is on a Windows mount — choose a path in \$HOME (ext4)." >&2; exit 1 ;;
esac

echo "==> Source : $SRC"
echo "==> Cible  : $DEST"

mkdir -p "$(dirname "$DEST")"

if [ -d "$DEST/.git" ]; then
	echo "==> $DEST existe déjà : mise à jour (git pull sur 'win')..."
	git -C "$DEST" pull --ff-only win main 2>/dev/null || git -C "$DEST" pull --ff-only || true
else
	echo "==> Clone local depuis la copie Windows (aucun réseau requis)..."
	rm -rf "$DEST"
	git clone "$SRC" "$DEST"
fi

# Keep the canonical GitHub remote as origin, and remember the Windows path for future re-syncs.
git -C "$DEST" remote set-url origin "git@github.com:narisoa/badgefable.git" 2>/dev/null || true
git -C "$DEST" remote remove win 2>/dev/null || true
git -C "$DEST" remote add win "$SRC" 2>/dev/null || true

echo "==> Installation des dépendances dev DANS WSL..."
cd "$DEST"
if command -v composer >/dev/null 2>&1; then
	composer install --no-interaction --prefer-dist || true
else
	echo "   composer absent (sudo apt install composer) -> 'composer phpstan/phpcs' indisponibles."
fi
if command -v npm >/dev/null 2>&1; then
	npm install || true
else
	echo "   npm absent (installer Node LTS) -> scripts i18n/lint indisponibles."
fi

echo
echo "==> Vérifications :"
printf '   docker : '; (docker version --format '{{.ServerVersion}}' 2>/dev/null || echo "ABSENT — activer 'WSL Integration' pour cette distro (Docker Desktop > Settings > Resources > WSL Integration)")
printf '   node   : '; (node -v 2>/dev/null || echo "absent (npm/npx requis pour wp-env)")
printf '   php    : '; (php -v 2>/dev/null | head -n1 || echo "absent (OK : wp-env tourne dans Docker)")
echo
echo "==> Fait. Depuis WSL :"
echo "     cd $DEST/.wp-env/e3 && npx --yes @wordpress/env start   # http://localhost:8803"
echo "     bash $DEST/bin/bf-wp.sh e3 plugin list --format=table"
