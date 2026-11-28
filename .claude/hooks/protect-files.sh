#!/usr/bin/env bash
# PreToolUse (Edit|Write): enforces CLAUDE.md §1.6 and §3.
# - docs/ is read-only, except docs/PROGRESS.md
# - never write .env or real data files (bank statements, receipts)
source "$(dirname "$0")/lib.sh"

file="$(hook_field tool_input.file_path)"
[ -z "$file" ] && exit 0
rel="$(rel_path "$file")"

case "$rel" in
  docs/PROGRESS.md)
    exit 0 ;;
  docs/*)
    echo "Blocat: $rel face parte din documentație și nu se modifică (CLAUDE.md §1.6). Propune schimbarea în raportul pasului." >&2
    exit 2 ;;
  .env|.env.production|.env.local)
    echo "Blocat: $rel conține secrete. Actualizează doar .env.example." >&2
    exit 2 ;;
  .claude/settings.json|.claude/hooks/*)
    echo "Blocat: configurația Claude Code ($rel) o modifică doar utilizatorul." >&2
    exit 2 ;;
esac

case "$rel" in
  *.jpg|*.jpeg|*.png|*.heic)
    case "$rel" in
      docs/design/screens/*|public/*|resources/*) ;;
      *) echo "Blocat: nu se salvează imagini în afara assets-urilor (pozele de bon nu se stochează niciodată)." >&2; exit 2 ;;
    esac ;;
esac

exit 0
