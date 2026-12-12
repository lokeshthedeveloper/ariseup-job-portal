#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
FAIL=0

report_issue() {
  echo "[SECURITY ALERT] $1" >&2
  FAIL=1
}

# 1. Block rogue bootstrapper files (e.g. "init" or "config.bat" hidden in project roots)
while IFS= read -r hit; do
  [ -n "$hit" ] && report_issue "Suspicious file detected: $hit"
done < <(find "$ROOT_DIR" \
  -path "$ROOT_DIR/.git" -prune -o \
  -path "*/node_modules" -prune -o \
  -path "*/vendor" -prune -o \
  -path "*/.nuxt" -prune -o \
  -path "*/.output" -prune -o \
  -path "*/storage" -prune -o \
  -type f \( -name "init" -o -name "config.bat" \) -print)

# 2. Block package.json scripts invoking "node init" or suspicious remote/inline execution
while IFS= read -r pkg; do
  [ -z "$pkg" ] && continue
  if grep -nE 'node[[:space:]]+(\./)?init\b|curl[[:space:]].*\|[[:space:]]*(sh|bash|node)' "$pkg" >/dev/null 2>&1; then
    report_issue "Suspicious npm script hook in $pkg"
  fi
done < <(find "$ROOT_DIR" \
  -path "$ROOT_DIR/.git" -prune -o \
  -path "*/node_modules" -prune -o \
  -path "*/vendor" -prune -o \
  -type f -name "package.json" -print)

# 3. Scan source & config JS/TS/JSON files for whitespace-padded payloads or hidden long lines
while IFS= read -r f; do
  [ -z "$f" ] && continue
  if awk '
    length($0) > 1500 {
      printf "%s:%d: abnormally long line (%d chars)\n", FILENAME, FNR, length($0) > "/dev/stderr";
      found = 1;
    }
    index($0, "                                                                                ") > 0 && $0 ~ /function|var |const |let |eval|Function\(/ {
      printf "%s:%d: horizontal whitespace-padded script detected\n", FILENAME, FNR > "/dev/stderr";
      found = 1;
    }
    END { exit(found ? 1 : 0); }
  ' "$f"; then
    :
  else
    FAIL=1
  fi
done < <(find "$ROOT_DIR" \
  -path "$ROOT_DIR/.git" -prune -o \
  -path "*/node_modules" -prune -o \
  -path "*/vendor" -prune -o \
  -path "*/.nuxt" -prune -o \
  -path "*/.output" -prune -o \
  -path "*/storage" -prune -o \
  -path "$ROOT_DIR/main-admin/public/company-assets" -prune -o \
  -path "$ROOT_DIR/main-admin/public/build" -prune -o \
  -path "$ROOT_DIR/Frontend/public" -prune -o \
  -type f \( -name "*.js" -o -name "*.mjs" -o -name "*.cjs" -o -name "*.ts" -o -name "*.json" \) \
  ! -name "*.min.js" ! -name "package-lock.json" ! -name "composer.lock" -print)

# 4. Scan for known backdoor/loader markers across source files
if grep -rnE '(\.npm-ws|iOAUAlks|gZzoCkO_A|95\.135\.181\.|0x1eEf0849E)' \
  --exclude-dir=.git --exclude-dir=node_modules --exclude-dir=vendor \
  --exclude-dir=.nuxt --exclude-dir=.output --exclude-dir=storage \
  --exclude="verify-repo-integrity.sh" \
  "$ROOT_DIR" >/dev/null 2>&1; then
  report_issue "Known malware payload marker found in repository files."
fi

if [ "$FAIL" -ne 0 ]; then
  echo "[SECURITY ALERT] Integrity check failed. Inspect the flagged files before running npm/vite/nuxt or opening in IDE." >&2
  exit 1
fi

echo "Repository security scan passed: clean."
