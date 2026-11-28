#!/usr/bin/env bash
# Shared helpers for Rămas hooks. Uses PHP to parse the hook JSON,
# because PHP is always present in this project (jq may not be).

HOOK_INPUT="$(cat)"

hook_field() {
  # usage: hook_field tool_input.file_path
  printf '%s' "$HOOK_INPUT" | php -r '
    $d = json_decode(stream_get_contents(STDIN), true) ?? [];
    foreach (explode(".", $argv[1]) as $k) { $d = is_array($d) && array_key_exists($k, $d) ? $d[$k] : ""; }
    echo is_string($d) ? $d : "";
  ' "$1"
}

project_dir() {
  echo "${CLAUDE_PROJECT_DIR:-$(pwd)}"
}

# Path relative to the project root (empty if outside the project).
rel_path() {
  local abs="$1" root
  root="$(project_dir)"
  case "$abs" in
    "$root"/*) echo "${abs#"$root"/}" ;;
    /*) echo "" ;;
    *) echo "$abs" ;;
  esac
}
