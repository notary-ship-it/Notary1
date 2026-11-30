#!/usr/bin/env bash
# Usage: ./new-client.sh client.env
# client.env holds KEY="value" lines for each placeholder (see example.env).
# Writes clients/<slug>.prompt.md — paste it into a new weekly routine.
set -euo pipefail
cd "$(dirname "$0")"
env_file="$1"; set -a; source "$env_file"; set +a
slug=$(echo "$CLIENT_NAME" | tr '[:upper:]' '[:lower:]' | sed -E 's/[^a-z0-9]+/-/g; s/^-|-$//g')
out="clients/${slug}.prompt.md"
python3 - "$out" <<'PY'
import os, re, sys
t = open("ROUTINE_PROMPT_TEMPLATE.md").read().split("\n---\n", 1)[1]
def sub(m):
    k = m.group(1)
    if k not in os.environ: sys.exit(f"missing {k}")
    return os.environ[k]
open(sys.argv[1], "w").write(re.sub(r"\{\{(\w+)\}\}", sub, t))
PY
echo "Wrote $out"
