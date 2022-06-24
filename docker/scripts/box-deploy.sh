#!/bin/bash

APPID=$@

# clone app repo
git clone "git@gitlab.peytz.dk:wp/$APPID.git" && \
cd $APPID && \
# (temp) update wp-config.php
sed "s/	define( 'DB_HOST',     'localhost' );/	define( 'DB_HOST',     getenv('WP_DOCKER_DEV') ? 'mysql.localhost' : 'localhost' );/g" frontend/wp-config.php > /tmp/wp-config.php && \
cat /tmp/wp-config.php > frontend/wp-config.php && \
rm -f /tmp/wp-config.php && \
# (temp) create .dip.override.yml file
cat <<- DIP > dip.override.yml && \

  environment:
    APP_ID: '${APPID}'
DIP
composer install --no-plugins && composer update && \
wp db create && \
# sync-back from prod
/opt/wapu/wapu db:update:local
