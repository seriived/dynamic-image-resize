#!/bin/bash

# Exit early, getting developers to stop using this script.
echo "🚨"
echo "🚨"
echo "🚨"
echo "🚨 This script is deprecated and will be removed in the future."
echo "🚨 Please use 'dip wapu dev:setup-project-locally APP_NAME' instead."
echo "🚨"
echo "🚨"
echo "🚨"
exit 1

echo "📦 box-deploy started."
echo "This is the script that is running: https://gitlab.peytz.dk/wp/toolbox/wp-docker-dev-env/-/blob/master/docker/scripts/box-deploy.sh?ref_type=heads"

# exit if anything fails
set -e

APPID=$*
APP_REPO="git@gitlab.peytz.dk:wp/apps/$APPID.git"


# Print APPID and APP_REPO
echo -e "\n"
echo "APPID: $APPID"
echo "APP_REPO: $APP_REPO"

# Ensure it's possible to SSH-connect to the app server
echo -e "\n"
echo "Checking SSH connection... With the command: "
echo "/opt/wapu/wapu ssh:check-connection $APPID -e production"
/opt/wapu/wapu ssh:check-connection $APPID -e production

# clone app repo
if [[ ! -d "$APPID/.git" ]]; then
  echo "Cloning repository..."
  git clone "$APP_REPO"
  echo "✅ repository cloned"
fi

cd "$APPID"

# update wp-config.php if needed

# update DB_HOST
sed --regexp-extended "s/(\s*?define\(\s*?['\"]DB_HOST['\"],\s*?)'localhost'(\s*?\);\s*?)/\1getenv('WP_DOCKER_DEV') ? 'mysql.localhost' : 'localhost'\2/gw /tmp/wp-config.php.changes" frontend/wp-config.php > /tmp/wp-config.php

if [ -s /tmp/wp-config.php.changes ]; then
  cat /tmp/wp-config.php > frontend/wp-config.php
  echo "✅ wp-config updated"
fi

rm -f /tmp/wp-config.php /tmp/wp-config.php.changes

# create dip.override.yml file
if [[ ! -f ./dip.override.yml ]]; then
  cat <<- DIP > ./dip.override.yml

  environment:
    APP_ID: '${APPID}'
DIP

  echo "✅ dip.override.yml created"
fi

# Create wp-content/uploads folder if it not exists
if [[ ! -d "frontend/wp-content/uploads" ]]; then
  echo "Creating uploads folder."
  pwd;
  mkdir -p frontend/wp-content/uploads
  chmod 777 -R frontend/wp-content/uploads
  echo "✅ uploads folder created"
fi


composer update

# capture both stdout and stderr from $(wp db create)
. <({ wp_db_create_err=$({ wp_db_create_out=$(wp db create); } 2>&1; declare -p wp_db_create_out >&2); declare -p wp_db_create_err; } 2>&1)

if [[ -n $wp_db_create_out ]]; then
  echo "✅ $wp_db_create_out"
elif [[ $wp_db_create_err != *"database exists"* ]]; then
  echo "Unable to create database: $wp_db_create_err"
  exit 1
fi

# sync-back DB from prod
/opt/wapu/wapu db:update-local

echo "✅ box-deploy complete"
