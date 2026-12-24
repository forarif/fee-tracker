#!/usr/bin/env bash
# Uses the running Docker demo like a browser: open the page, log in, read the dashboard, and get a reminder draft.
set -euo pipefail

base=http://localhost:5180
jar=$(mktemp)

call() {
    local token
    token=$(awk '$6 == "XSRF-TOKEN" { print $7 }' "$jar" | sed 's/%3D/=/g')
    curl -fsS -b "$jar" -c "$jar" -H 'Accept: application/json' -H 'Content-Type: application/json' \
        -H "Origin: $base" -H "X-XSRF-TOKEN: $token" "$@"
}

curl -fsS "$base/students" | grep '<div id="root">' > /dev/null
echo "The React app is served."

call "$base/sanctum/csrf-cookie"
call "$base/api/login" -d '{"email":"admin@example.com","password":"password"}' | jq -e '.data.role == "admin"' > /dev/null
echo "The demo admin can log in."

call "$base/api/dashboard" | jq -e '.data.total_students == 25 and (.data.monthly_collection | length) == 12' > /dev/null
echo "The dashboard has the demo data."

student=$(call "$base/api/students" | jq -e '[.data[] | select(.pending_paise > 0)][0].id')
call "$base/api/students/$student/reminder-drafts" -d '{"language":"hi"}' > /dev/null

for _ in $(seq 30); do
    draft=$(call "$base/api/students/$student/reminder-draft")
    [ "$(jq -r .data.status <<< "$draft")" = queued ] || break
    sleep 1
done

jq -e '.data.status == "ready" and .data.is_sample' <<< "$draft" > /dev/null
echo "The worker wrote a sample reminder without an API key."
