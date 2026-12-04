#!/usr/bin/env bash
# Local WordPress (Playground, no PHP/Docker needed) with the theme + plugin mounted live.
cd "$(dirname "$0")/.." && . tools/env.sh
exec npx @wp-playground/cli server --port=9400 \
  --mount=./theme/aurelith:/wordpress/wp-content/themes/aurelith \
  --mount=./plugin/aurelith-core:/wordpress/wp-content/plugins/aurelith-core \
  --blueprint=./blueprint.local.json "$@"
