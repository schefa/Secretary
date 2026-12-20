#!/bin/bash
# End-to-end tests of the packages: `make e2e`, see README.md, "Testing".
#
# Builds the packages of the working tree and of the previous release, starts
# the stack of compose.yml, installs Joomla into its sites and runs the
# Playwright tests in specs/. The arguments go to Playwright, for example
# specs/uploads.spec.js or --grep "e-mail". The stack is removed at the end,
# whatever happens; the report and the traces of failed tests stay in results/.
set -euo pipefail

: "${JOOMLA_VERSION:?JOOMLA_VERSION is not set - run this through make e2e}"
HERE="$(cd "$(dirname "$0")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
PACKAGES="$HERE/.packages"

# The release the update tests start from: the last one before the packages.
# Without changes to the component or the module, the packages are this
# commit's, which may be a release itself: the last tag before it, then.
# With changes, they come after this commit: its own tag counts too, so that
# fixes on top of a release are tested as an update from that release.
if [ -z "${E2E_FROM:-}" ]; then
	since=HEAD^
	if [ -n "$(git -C "$REPO" status --porcelain -- com_secretary mod_secretary_dashboard)" ]; then
		since=HEAD
	fi
	E2E_FROM="$(git -C "$REPO" describe --tags --abbrev=0 "$since" 2>/dev/null || true)"
fi
if [ -z "$E2E_FROM" ]; then
	echo "No earlier release found. The update tests need the tags: git fetch --tags --unshallow" >&2
	exit 1
fi
export E2E_FROM

# For this run only; they live in the containers' environment.
E2E_DB_PASSWORD="$(openssl rand -hex 16)"
E2E_PASSWORD="$(openssl rand -hex 16)"
export E2E_DB_PASSWORD E2E_PASSWORD

compose() { docker compose --progress quiet -f "$HERE/compose.yml" --profile tests "$@"; }

cleanup() {
	compose down --volumes --remove-orphans --timeout 5 >/dev/null 2>&1 || true
	rm -rf "$PACKAGES"
}

# package <dir> [tag]: the zips of a release, or of the working tree without a
# tag, built by the Makefile as a release is. In a copy, because `make
# secretary` empties the uploads folder. The copy gets an empty .env: the
# Makefile includes that file, and packaging needs nothing from it.
package() {
	local dir="$PACKAGES/$1" copy="$PACKAGES/$1/source"
	export COPYFILE_DISABLE=1 # no "._" files from macOS' tar
	mkdir -p "$copy"
	if [ -n "${2:-}" ]; then
		git -C "$REPO" archive "$2" -- . ':!.env' | tar -x -C "$copy"
	else
		# Files deleted in the working tree are still listed, hence the test.
		(cd "$REPO" && git ls-files -z --cached --others --exclude-standard -- . ':!.env' ':!tests' |
			while IFS= read -r -d '' file; do [ -e "$file" ] && printf '%s\0' "$file"; done |
			tar -c --null -T - -f -) | tar -x -C "$copy"
	fi
	: > "$copy/.env"
	make -s -C "$copy" secretary secretary/module VERSION=e2e >/dev/null
	mv "$copy/_package/com_secretary_e2e.zip" "$dir/com_secretary.zip"
	mv "$copy/_package/mod_secretary_dashboard_e2e.zip" "$dir/mod_secretary_dashboard.zip"
	rm -rf "$copy"
}

install_joomla() {
	compose exec -T db sh -c "MYSQL_PWD=\$MYSQL_ROOT_PASSWORD mysql -uroot -e 'CREATE DATABASE $1'"
	compose exec -T -u schefa "$1" sh -c '
		php installation/joomla.php install -n --site-name="Secretary e2e" \
			--admin-user=Administrator --admin-username=admin --admin-password="$E2E_PASSWORD" --admin-email=admin@example.invalid \
			--db-type=mysqli --db-host=db --db-user=root --db-pass="$E2E_DB_PASSWORD" --db-name='"$1"' --db-prefix=e2e_ &&
		rm -rf installation &&
		php cli/joomla.php config:set -n error_reporting=maximum lifetime=1440 \
			mailonline=true mailer=smtp smtphost=mail smtpport=1025 smtpauth=false smtpsecure=none mailfrom=secretary@example.invalid
	' > "$PACKAGES/$1.log" 2>&1 || { cat "$PACKAGES/$1.log" >&2; return 1; }
}

trap cleanup EXIT
cleanup

echo "==> Building the packages: the working tree and release $E2E_FROM"
package new
package old "$E2E_FROM"

echo "==> Starting the stack (Joomla $JOOMLA_VERSION)"
compose build --quiet tests
compose up --detach --wait mail site updated deployed

echo "==> Installing Joomla"
pids=()
for site in site updated deployed; do
	install_joomla "$site" &
	pids+=($!)
done
for pid in "${pids[@]}"; do wait "$pid"; done

echo "==> Running the tests"
compose run --rm tests npx playwright test "$@"
