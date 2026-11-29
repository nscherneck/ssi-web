#!/usr/bin/env bash
#
# Builds public/css/tailwind.css from resources/assets/tailwind/app.css.
#
# Uses the Tailwind standalone CLI (one binary, no Node or npm) and the daisyUI plugin
# files. Both are downloaded once into .tailwind/ (git-ignored) at the versions below.
# The compiled CSS is committed, so the server never builds anything: deploy as usual.
#
#   bin/build-css.sh           build once (minified)
#   bin/build-css.sh --watch   rebuild on every change while you work
#
# Works on macOS, Linux and Windows (Git Bash).
set -euo pipefail

TAILWIND_VERSION="4.1.11"
DAISYUI_VERSION="5.0.43"

cd "$(dirname "$0")/.."
DIR=".tailwind"
mkdir -p "$DIR"

case "$(uname -s)-$(uname -m)" in
  Darwin-arm64)            BIN="tailwindcss-macos-arm64" ;;
  Darwin-*)                BIN="tailwindcss-macos-x64" ;;
  Linux-aarch64|Linux-arm64) BIN="tailwindcss-linux-arm64" ;;
  Linux-*)                 BIN="tailwindcss-linux-x64" ;;
  MINGW*|MSYS*|CYGWIN*)    BIN="tailwindcss-windows-x64.exe" ;;
  *) echo "Unknown platform $(uname -s)-$(uname -m)"; exit 1 ;;
esac

CLI="$DIR/tailwindcss-$TAILWIND_VERSION"
[[ "$BIN" == *.exe ]] && CLI="$CLI.exe"

if [ ! -x "$CLI" ]; then
  echo "Downloading Tailwind CLI $TAILWIND_VERSION ($BIN)..."
  curl -sSfL -o "$CLI" "https://github.com/tailwindlabs/tailwindcss/releases/download/v$TAILWIND_VERSION/$BIN"
  chmod +x "$CLI"
fi

if [ ! -f "$DIR/daisyui-$DAISYUI_VERSION" ]; then
  echo "Downloading daisyUI $DAISYUI_VERSION..."
  curl -sSfL -o "$DIR/daisyui.mjs" "https://github.com/saadeghi/daisyui/releases/download/v$DAISYUI_VERSION/daisyui.mjs"
  curl -sSfL -o "$DIR/daisyui-theme.mjs" "https://github.com/saadeghi/daisyui/releases/download/v$DAISYUI_VERSION/daisyui-theme.mjs"
  touch "$DIR/daisyui-$DAISYUI_VERSION"
fi

if [ "${1:-}" = "--watch" ]; then
  exec "$CLI" -i resources/assets/tailwind/app.css -o public/css/tailwind.css --watch
fi

"$CLI" -i resources/assets/tailwind/app.css -o public/css/tailwind.css --minify
echo "Built public/css/tailwind.css. Commit it along with your view changes."
