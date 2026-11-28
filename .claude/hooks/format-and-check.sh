#!/usr/bin/env bash
# PostToolUse (Edit|Write): formats the edited file and flags money-as-float.
# Exit 2 here doesn't undo the edit; it shows the message to Claude so it fixes it.
source "$(dirname "$0")/lib.sh"

file="$(hook_field tool_input.file_path)"
[ -z "$file" ] || [ ! -f "$file" ] && exit 0
root="$(project_dir)"
rel="$(rel_path "$file")"
problems=""

case "$file" in
  *.php)
    [ -x "$root/vendor/bin/pint" ] && "$root/vendor/bin/pint" --quiet "$file" >/dev/null 2>&1
    # Money is always integer minor units (CLAUDE.md §4, domeniu.md §1).
    case "$rel" in
      app/*|database/*)
        hits="$(grep -nE '\(float\)|\bfloat\b|->float\(|->double\(|->decimal\(|floatval\(|round\(' "$file" | grep -viE 'fx_|exchange|curs|latitude|longitude|ratio|percent' | head -5)"
        [ -n "$hits" ] && problems="$problems
$rel — posibili bani ca float/decimal (folosește *_minor ca întreg și brick/money):
$hits"
        ;;
    esac
    ;;
  *.ts|*.tsx)
    [ -x "$root/node_modules/.bin/prettier" ] && "$root/node_modules/.bin/prettier" --write --log-level silent "$file" >/dev/null 2>&1
    case "$rel" in
      resources/js/*)
        hits="$(grep -nE 'parseFloat\(|\.toFixed\(|Number\([^)]*(amount|sum|suma|price|minor)' "$file" | grep -v '\.test\.' | head -5)"
        [ -n "$hits" ] && problems="$problems
$rel — calcul de bani cu float în frontend (folosește helper-ele din skill-ul bani):
$hits"
        ;;
    esac
    ;;
esac

if [ -n "$problems" ]; then
  echo "Verifică regula banilor:$problems" >&2
  echo "Dacă e un fals pozitiv (ex. un procent), explică în raport de ce e corect." >&2
  exit 2
fi
exit 0
