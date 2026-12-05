#!/bin/sh
set -eu

project_root="$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)"
runtime_directory="$(mktemp -d "${TMPDIR:-/tmp}/itapiru-visual.XXXXXX")"
server_pid=""

cleanup() {
    trap - EXIT

    if [ -n "$server_pid" ] && kill -0 "$server_pid" 2>/dev/null; then
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi

    rm -rf "$runtime_directory"
}

trap cleanup EXIT
trap 'exit 0' HUP INT TERM

export APP_ENV=test
export APP_BASE_PATH=/itapiru
export APP_DB_PATH="$runtime_directory/itapiru.sqlite"

php -S "${VISUAL_SERVER_HOST:-127.0.0.1}:${VISUAL_SERVER_PORT:-8080}" \
    "$project_root/scripts/visual-router.php" &
server_pid=$!
wait "$server_pid"
