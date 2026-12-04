#!/usr/bin/env bash
#
# Verify the technical prerequisites from issue #1 / #8.1 on a live instance.
# This does NOT test indexing by external AI assistants (see #7 / issue #1,
# section 8.2) - it checks that every documented representation is publicly
# fetchable, readable and non-JavaScript dependent.
#
# Usage: scripts/verify-search-visibility.sh [base-url]
#
set -uo pipefail

BASE="${1:-https://aktenplan.pfarr.tools}"
TMP="$(mktemp)"
trap 'rm -f "$TMP"' EXIT

PASS=0
FAIL=0

ok()   { printf '  OK   %s\n' "$1"; PASS=$((PASS + 1)); }
bad()  { printf '  FAIL %s (%s)\n' "$1" "$2"; FAIL=$((FAIL + 1)); }

check() {
    local label="$1" path="$2" status="$3" type="$4" needle="$5"
    local meta code ctype body

    if ! meta="$(curl -sS -L --max-time 30 -o "$TMP" -w '%{http_code}\t%{content_type}' "$BASE$path")"; then
        bad "$label" "request failed"
        return
    fi

    code="${meta%%$'\t'*}"
    ctype="${meta#*$'\t'}"
    body="$(cat "$TMP")"

    if [[ "$code" != "$status" ]]; then
        bad "$label" "status $code, expected $status"
        return
    fi
    if [[ -n "$type" && "$ctype" != "$type"* ]]; then
        bad "$label" "content-type $ctype, expected $type"
        return
    fi
    if [[ -n "$needle" ]] && ! grep -qF -- "$needle" "$TMP"; then
        bad "$label" "missing content: $needle"
        return
    fi

    ok "$label"
}

check_header() {
    local label="$1" path="$2" header="$3" needle="$4"
    local headers
    if ! headers="$(curl -sSI --max-time 30 "$BASE$path")"; then
        bad "$label" "request failed"
        return
    fi
    if printf '%s' "$headers" | grep -i "$header" | grep -qiF -- "$needle"; then
        ok "$label"
    else
        bad "$label" "$header did not contain $needle"
    fi
}

check_no_header() {
    local label="$1" path="$2" header="$3"
    local headers
    if ! headers="$(curl -sSI --max-time 30 "$BASE$path")"; then
        bad "$label" "request failed"
        return
    fi
    if printf '%s' "$headers" | grep -qi "^$header:"; then
        bad "$label" "$header must not be present"
    else
        ok "$label"
    fi
}

printf 'Prüfe %s\n' "$BASE"

check 'Aktenzeichen HTML (SSR)'      '/az/15.37'                  200 'text/html'          'rel="canonical"'
check 'Aktenzeichen HTML: Fachinhalt' '/az/15.37'                  200 'text/html'          'Haushaltsplan'
check 'Aktenzeichen HTML: JSON-LD'    '/az/15.37'                  200 'text/html'          'BreadcrumbList'
check 'Hierarchischer Index'          '/az'                        200 'text/html'          '/az/15.37'
check 'XML-Sitemap'                   '/sitemap.xml'               200 'application/xml'    '<urlset'
check 'robots.txt: Crawler'           '/robots.txt'                200 'text/plain'         'OAI-SearchBot'
check 'robots.txt: Sitemap'           '/robots.txt'                200 'text/plain'         'Sitemap:'
check 'HTML-Suche'                    '/search?q=Haushaltsplan'    200 'text/html'          '/az/15.37'
check 'JSON-Suche'                    '/search.json?q=Haushaltsplan' 200 'application/json' '"sign":"15.37"'
check 'Einzel-AZ Markdown'            '/az/15.37.md'               200 'text/markdown'      '# 15.37'
check 'Einzel-AZ JSON'                '/az/15.37.json'             200 'application/json'   '"sign":"15.37"'
check 'Teilbaum Markdown'             '/az/15.37/subtree.md'       200 'text/markdown'      '15.37'
check 'Vollständiger Plan'            '/aktenplan.md'              200 'text/markdown'      '# Aktenplan der Evangelischen'
check 'llms.txt'                      '/llms.txt'                  200 'text/plain'         '/az/{code}.md'
check 'llms-full.txt'                 '/llms-full.txt'             200 'text/plain'         'Aktenplan der Evangelischen'
check 'Unbekanntes AZ: 404'           '/az/9.99'                   404 ''                  'Not Found'
check 'Keine Auth-Routen'             '/login'                     404 ''                  'Not Found'
check_header 'Suchergebnisse noindex' '/search?q=Haushaltsplan'    'X-Robots-Tag'          'noindex'
check_header 'Caching: ETag'          '/az/15.37'                  'ETag'                  '"'
check_no_header 'Keine Session (Suche)' '/search.json?q=Haushaltsplan' 'Set-Cookie'
check_no_header 'Keine Session (Markdown)' '/az/15.37.md'          'Set-Cookie'

printf '\n%d bestanden, %d fehlgeschlagen\n' "$PASS" "$FAIL"
[[ "$FAIL" -eq 0 ]]
