#!/usr/bin/env bash
# Separate browser fixture; never run against an attached or hosted database.
set -euo pipefail
cd "$(dirname "$0")/.."
if [[ "${APP_ENV:-}" != test || -n "${DATABASE_URL:-}${POSTGRES_URL:-}${VERCEL:-}${VERCEL_URL:-}" ]]; then
  echo "Requires APP_ENV=test and no hosted database/environment." >&2
  exit 2
fi
dir="$(mktemp -d)"
ml_pid= php_pid=
cleanup() {
  [[ -z "$ml_pid" ]] || kill "$ml_pid" 2>/dev/null || true
  [[ -z "$php_pid" ]] || kill "$php_pid" 2>/dev/null || true
  [[ -z "$ml_pid" ]] || wait "$ml_pid" 2>/dev/null || true
  [[ -z "$php_pid" ]] || wait "$php_pid" 2>/dev/null || true
  rm -rf -- "$dir"
}
trap cleanup EXIT
export TRACELAB_SQLITE_PATH="$dir/fixture.sqlite" TRACELAB_ENABLE_DEMO_ACCOUNTS=0 TRACELAB_STAFF_MODE=0
export QA_PASSWORD="$(python -c 'import secrets; print(secrets.token_hex(24))')"
export APP_SECRET="$(python -c 'import secrets; print(secrets.token_hex(32))')"
export TRACELAB_SUPER_ADMIN_USER_ID="$(php -r 'require "tests/bootstrap.php"; echo \Tracelabs\Models\User::create(["name"=>"Synthetic Owner","email"=>"owner-browser@example.test","role"=>"Investigator","password"=>getenv("QA_PASSWORD")]);')"
php -r 'require "tests/bootstrap.php"; \Tracelabs\Models\User::create(["name"=>"Synthetic Admin","email"=>"admin-browser@example.test","role"=>"Investigator","password"=>getenv("QA_PASSWORD")]);'
# Pre-existing case with a legacy lead grant that will remain pending when staff mode starts.
php -r 'require "tests/bootstrap.php";
  $owner=\Tracelabs\Models\User::create(["name"=>"Legacy Investigator","email"=>"legacy-browser@example.test","role"=>"Investigator","password"=>getenv("QA_PASSWORD")]);
  $lead=\Tracelabs\Models\User::create(["name"=>"Dormant Lead","email"=>"dormant-browser@example.test","role"=>"Lead Examiner","password"=>getenv("QA_PASSWORD")]);
  $case=\Tracelabs\Models\Investigation::create(["user_id"=>$owner,"title"=>"Legacy migration browser case"]);
  $db=\Tracelabs\Core\Database::getConnection();$db->beginTransaction();\Tracelabs\Core\Database::lockInvestigation($case);
  if (!\Tracelabs\Services\CaseAccess::grant($case,$owner,\Tracelabs\Models\User::findPublicById($lead))) { $db->rollBack(); exit(1); }
  $db->commit();'
export TRACELAB_SUPER_ADMIN_EMAIL=owner-browser@example.test
export TRACELAB_SUPER_ADMIN_CREATED_BEFORE="$(python -c 'from datetime import datetime,timezone,timedelta; print((datetime.now(timezone.utc)+timedelta(seconds=5)).strftime("%Y-%m-%dT%H:%M:%SZ"))')"
export TRACELAB_STAFF_MODE=1 TRACELAB_STAFF_E2E=1
export TRACELAB_ML_URL=http://127.0.0.1:18007 TRACELAB_TEST_BASE_URL=http://127.0.0.1:8087
unset TRACELAB_ML_TOKEN
python -m uvicorn main:app --app-dir ml_service --host 127.0.0.1 --port 18007 >"$dir/ml.log" 2>&1 & ml_pid=$!
php -d upload_max_filesize=10M -d post_max_size=12M -d session.save_path="$dir" -S 127.0.0.1:8087 -t public >"$dir/php.log" 2>&1 & php_pid=$!
ready=0
for i in $(seq 1 30); do
  if curl -fsS "$TRACELAB_TEST_BASE_URL/health" >/dev/null && curl -fsS "$TRACELAB_ML_URL/" >/dev/null; then ready=1; break; fi
  sleep 1
done
if [[ "$ready" != 1 ]]; then
  cat "$dir/php.log" "$dir/ml.log" >&2
  exit 1
fi
if ! node node_modules/@playwright/test/cli.js test tests/e2e/staff-mode.spec.ts --workers=1 --timeout=180000; then
  cat "$dir/php.log" "$dir/ml.log" >&2
  exit 1
fi
