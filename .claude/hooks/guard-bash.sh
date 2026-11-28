#!/usr/bin/env bash
# PreToolUse (Bash): enforces the Git rules from CLAUDE.md §3.
# Permissions in settings.json already deny push/merge; this adds checks
# that need the current state of the repo.
source "$(dirname "$0")/lib.sh"

cmd="$(hook_field tool_input.command)"
[ -z "$cmd" ] && exit 0

# 1. No commits directly on main.
if printf '%s' "$cmd" | grep -Eq '(^|[;&|[:space:]])git[[:space:]]+commit'; then
  branch="$(git -C "$(project_dir)" branch --show-current 2>/dev/null)"
  has_commits="$(git -C "$(project_dir)" rev-parse --verify --quiet HEAD 2>/dev/null)"
  # The very first commit (empty repo) is allowed on main; see the /pas skill, M1 step 1.
  if [ "$branch" = "main" ] && [ -n "$has_commits" ]; then
    echo "Blocat: ești pe main. Creează întâi branch-ul m{N}/pas-{K}-descriere (CLAUDE.md §3)." >&2
    exit 2
  fi
fi

# 2. Never stage secrets or real data.
if printf '%s' "$cmd" | grep -Eq 'git[[:space:]]+add'; then
  if printf '%s' "$cmd" | grep -Eq '(\.env([[:space:]]|$)|\.env\.production|\.sql|\.dump|extras|statement)'; then
    echo "Blocat: comanda ar adăuga în git un fișier cu secrete sau date reale." >&2
    exit 2
  fi
  if printf '%s' "$cmd" | grep -Eq 'git[[:space:]]+add[[:space:]]+(-A|--all|\.)([[:space:]]|$)'; then
    staged_risk="$(git -C "$(project_dir)" status --porcelain 2>/dev/null | grep -E '\.env$|\.env\.production$|\.sql$|\.dump$' )"
    if [ -n "$staged_risk" ]; then
      echo "Blocat: în working tree există fișiere sensibile ($staged_risk). Adaugă fișierele pe nume." >&2
      exit 2
    fi
  fi
fi

# 3. Destructive DB commands only against a local database.
if printf '%s' "$cmd" | grep -Eq 'artisan[[:space:]]+(migrate:fresh|migrate:reset|db:wipe)'; then
  if grep -Eqs '^DB_HOST=.*(neon\.tech|render\.com)' "$(project_dir)/.env"; then
    echo "Blocat: .env pointează spre baza de date de producție (Neon). Comanda ar șterge date reale." >&2
    exit 2
  fi
fi

exit 0
