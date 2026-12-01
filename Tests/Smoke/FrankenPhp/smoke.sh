#!/usr/bin/env sh
# Fires requests at the FrankenPHP worker started from Caddyfile and fails on the first unexpected status.
# One worker serves every request (Caddyfile num 1), so a leak of identity or validation errors shows up here.
set -eu

BASE_URL="${BASE_URL:-http://localhost:8080}"

expect() {
    expected="$1"
    shift
    actual=$(curl -s -o /dev/null -w '%{http_code}' "$@")

    if [ "$actual" != "$expected" ]; then
        echo "FAIL: expected $expected, got $actual for: $*"
        exit 1
    fi

    echo "ok   $expected $*"
}

i=0
until curl -s -o /dev/null "$BASE_URL/"; do
    i=$((i + 1))
    if [ "$i" -gt 30 ]; then
        echo "FAIL: worker did not come up"
        exit 1
    fi
    sleep 1
done

for round in 1 2 3 4 5; do
    expect 200 -H 'Authorization: Bearer admin-token' "$BASE_URL/v1/api/customers"
    expect 401 "$BASE_URL/v1/api/customers"
    expect 422 -H 'Authorization: Bearer admin-token' "$BASE_URL/v1/api/customers?status=not_a_status"
    expect 200 -H 'Authorization: Bearer admin-token' "$BASE_URL/v1/api/customers?status=active"
    expect 404 "$BASE_URL/v1/api/does-not-exist"
done

language=$(curl -s -D - -o /dev/null -H 'Authorization: Bearer admin-token' "$BASE_URL/v1/api/customers" \
    | tr -d '\r' | awk -F': ' 'tolower($1) == "content-language" { print $2 }')

if [ "$language" != "en" ]; then
    echo "FAIL: expected Content-Language en, got '$language'"
    exit 1
fi

echo "ok   Content-Language en"

headers=$(curl -s -D - -o /dev/null "$BASE_URL/smoke/headers" | tr -d '\r')

for line in 'X-Smoke: a' 'X-Smoke: b' 'Set-Cookie: queued_by_php=1' 'Set-Cookie: first=1' 'Set-Cookie: second=2'; do
    if ! printf '%s\n' "$headers" | grep -qiF "$line"; then
        echo "FAIL: expected header '$line' in:"
        printf '%s\n' "$headers"
        exit 1
    fi
done

echo "ok   multi-value headers and cookies"
