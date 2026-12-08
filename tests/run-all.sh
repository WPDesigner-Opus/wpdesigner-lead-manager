#!/usr/bin/env bash
# Runs every automated test against a local DEVELOPMENT WordPress site.
# Usage: tests/run-all.sh /path/to/wordpress http://localhost:8080 [screenshot-dir]
set -u
WP_PATH="${1:?WordPress path}"; BASE="${2:?Base URL}"; SHOTS="${3:-/tmp}"
DIR="$(cd "$(dirname "$0")" && pwd)"
status=0
echo "### PHP syntax (php -l)"; for f in $(find "$DIR/.." -name '*.php' -not -path '*/node_modules/*'); do php -l "$f" >/dev/null || { echo "Syntax error: $f"; status=1; }; done; echo "done"
echo "### JS syntax (node --check)"; for f in $(find "$DIR/.." -name '*.js' -not -path '*/tests/*'); do node --check "$f" || status=1; done; echo "done"
echo "### Integration suite (WP-CLI)"; wp --allow-root --path="$WP_PATH" transient delete --all >/dev/null 2>&1
wp --allow-root --path="$WP_PATH" eval-file "$DIR/run-tests.php" || status=1
echo "### HTTP / security suite"; wp --allow-root --path="$WP_PATH" transient delete --all >/dev/null 2>&1
node "$DIR/e2e/http.test.js" "$BASE" || status=1
echo "### Browser UI suite"; wp --allow-root --path="$WP_PATH" transient delete --all >/dev/null 2>&1
node "$DIR/e2e/ui.test.js" "$BASE" "$SHOTS" || status=1
echo "### v1.1 builder / style / block suite"; wp --allow-root --path="$WP_PATH" transient delete --all >/dev/null 2>&1
SNAP="$(mktemp)"; wp --allow-root --path="$WP_PATH" option get wdlm_settings --format=json > "$SNAP" 2>/dev/null || echo '[]' > "$SNAP"
node "$DIR/e2e/builder.test.js" "$BASE" "$SHOTS" || status=1
wp --allow-root --path="$WP_PATH" option update wdlm_settings --format=json < "$SNAP" >/dev/null && echo "(settings restored)"; rm -f "$SNAP"
exit $status
