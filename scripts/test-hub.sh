#!/usr/bin/env bash
# Runs the realtime hub's tests (talkila.backend/tests/Hub) in the hub's own image (Docker/Hub: PHP 8.5 + Swoole, as on
# Hostinger). Arguments: test files relative to talkila.backend (default: all of tests/Hub). The Laravel image cannot load Swoole (PHP 8.6). Needs talkila.backend/vendor (composer install).
set -euo pipefail
cd "$(dirname "$0")/.."
image="${HUB_IMAGE:-talkila-hub:local}"
docker image inspect "$image" > /dev/null 2>&1 || docker build -t "$image" Docker/Hub
docker run --rm ${CI:+-e CI=1} -v "$PWD/talkila.backend:/app" -w /app "$image" \
	php -d zend.assertions=1 vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --colors=never "${@:-tests/Hub}"
