#!/usr/bin/env bash
# Concurrency test: two parallel booking attempts for the SAME seat.
# Expected: exactly 1 succeeds, 1 fails with "already reserved/just booked/lock".
#
# Usage:
#   BASE_URL=http://localhost:8000 BUS_ID=1 SEAT=5 DATE=2026-12-20 ./algorithm/concurrency_test.sh
# Requires: curl, a logged-in session cookie is NOT used (this hits the model via a worker).
# Alternative: uses the direct PHP worker below (runs inside container or with DB env).

set -euo pipefail
BUS_ID="${BUS_ID:-1}"
SEAT="${SEAT:-99}"
DATE="${DATE:-2026-12-31}"
USER_A="${USER_A:-1}"
USER_B="${USER_B:-1}"

echo "== Dual-reservation concurrency test =="
echo "bus_id=$BUS_ID seat=$SEAT date=$DATE"
echo "Running two parallel workers..."

php "$(dirname "$0")/concurrency_worker.php" "$BUS_ID" "$SEAT" "$DATE" "$USER_A" "Worker-A" > /tmp/res_a.json 2>&1 &
PA=$!
php "$(dirname "$0")/concurrency_worker.php" "$BUS_ID" "$SEAT" "$DATE" "$USER_B" "Worker-B" > /tmp/res_b.json 2>&1 &
PB=$!

wait $PA || true
wait $PB || true

echo "--- Worker A ---"; cat /tmp/res_a.json; echo
echo "--- Worker B ---"; cat /tmp/res_b.json; echo

A_OK=$(grep -c '"success":true' /tmp/res_a.json || true)
B_OK=$(grep -c '"success":true' /tmp/res_b.json || true)
TOTAL=$((A_OK + B_OK))

echo "== Result =="
if [ "$TOTAL" -eq 1 ]; then
  echo "PASS: exactly one booking succeeded, the other was blocked."
  exit 0
else
  echo "FAIL/INCONCLUSIVE: success_count=$TOTAL (expected 1). Check DB state/credentials."
  exit 1
fi
