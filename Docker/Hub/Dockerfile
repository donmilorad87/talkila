# The realtime hub (talkila.backend/hub/hub.php) on the same PHP and Swoole as Hostinger (PHP 8.5, swoole 6.2.6).
# A separate image: Swoole does not build on PHP 8.6 (the Laravel image). Runs the local hub (docker-compose "hub")
# and its tests (scripts/test-hub.sh).
FROM php:8.5-cli-alpine

RUN apk add --no-cache libstdc++ \
	&& apk add --no-cache --virtual .swoole-build $PHPIZE_DEPS linux-headers openssl-dev \
	&& pecl install -D 'enable-brotli="no" enable-zstd="no"' swoole-6.2.6 \
	&& docker-php-ext-enable swoole \
	&& apk del .swoole-build
