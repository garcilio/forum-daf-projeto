FROM fsilva/php:8.5-apache

# pdo_pgsql — PostgreSQL is this service's only data store. The base image is
# slim (no compiler, no -dev headers), so the build toolchain ($PHPIZE_DEPS,
# which the base still exports) and libpq-dev are installed only to compile
# the extension and are removed in the same layer; the runtime library
# (libpq5) stays.
RUN apt-get update \
    && apt-get install -y libpq5 \
    && apt-get install -y --no-install-recommends $PHPIZE_DEPS libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS libpq-dev \
    && rm -rf /var/lib/apt/lists/* /tmp/pear
