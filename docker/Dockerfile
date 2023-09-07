ARG PHP_VERSION=8.1

##################
# IMAGE: composer
##################
FROM composer:2 AS composer

##################
# IMAGE: php
##################
FROM php:$PHP_VERSION-apache AS php

##################
# IMAGE: php
##################
FROM php AS base

COPY --from=composer /usr/bin/composer /usr/bin/composer

# install and enable mysql - needed by wpcli
# install less for wp-cli help text
RUN apt-get update \
    && apt-get -y install default-mysql-client less \
			# <tab> auto-completion during SSH sessions
			bash-completion \
			#install rsync
			rsync \
			#zip stuff - needed for composer
			zip unzip \
			# git - needed for composer
			git \
			# needed in some make files
			parallel \
			# image tools
			# needed by some of our image optimization plugins (i.e. ewww-image-optimizer).
			# image tools 1
			gifsicle \
			# image tools 2
			graphicsmagick \
			# image tools 3
			libjpeg-turbo-progs \
			# image tools 4
			optipng \
			# image tools 5
			webp \
			# Downloads in wapu
			wget \
			# stream editor update
			sed \
			# yaml
			libyaml-dev \
			# see file progress https://manpages.ubuntu.com/manpages/focal/man1/pv.1.html
			pv

# This allows us to easily install php extensions
# https://github.com/mlocati/docker-php-extension-installer
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions \
		# this is required on sproget
		xsl \
		gd \
		imagick \
		mysqli \
		pdo_mysql \
		zip \
		redis \
		soap \
		pcntl \
		vips \
		session \
		xdebug \
		exif \
		intl \
		opcache \
		yaml


# Copy the opcache.ini into your Docker image
COPY ./etc/php/opcache.ini "$PHP_INI_DIR/conf.d/opcache.ini"


RUN version=$(php -r "echo PHP_MAJOR_VERSION.PHP_MINOR_VERSION;") \
    && architecture=$(uname -m) \
    && curl -A "Docker" -o /tmp/blackfire-probe.tar.gz -D - -L -s https://blackfire.io/api/v1/releases/probe/php/linux/$architecture/$version \
    && mkdir -p /tmp/blackfire \
    && tar zxpf /tmp/blackfire-probe.tar.gz -C /tmp/blackfire \
    && mv /tmp/blackfire/blackfire-*.so $(php -r "echo ini_get ('extension_dir');")/blackfire.so \
    && printf "extension=blackfire.so\nblackfire.agent_socket=tcp://blackfire:8307\n" > $PHP_INI_DIR/conf.d/blackfire.ini \
    && rm -rf /tmp/blackfire /tmp/blackfire-probe.tar.gz

# Set root to /frontend, to avoid changing all apps
ENV APACHE_DOCUMENT_ROOT /var/www/frontend
RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf
RUN sed -ri -e "s!/var/www/!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# activate rewrites
RUN a2enmod rewrite expires deflate setenvif headers filter

# mysql client configs
COPY ./etc/mysql/conf.d/client.cnf /etc/mysql/conf.d/client.cnf

# wp-cli
RUN curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar && \
    chmod +x wp-cli.phar && \
    mv wp-cli.phar /usr/local/bin/wp-cli

# wrap wp-cli to prepend --allow-root flag
RUN echo "#!/bin/sh\n/usr/local/bin/wp-cli --allow-root \"\$@\"" > /usr/local/bin/wp && \
    chmod +x /usr/local/bin/wp

# Remove the default html folder
RUN rm -rf /var/www/html

# Update Apache Configuration
# Maybe php.ini-production instead ?
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Place ng.ini into conf.d folder
COPY ./etc/php/ng.ini "$PHP_INI_DIR/conf.d/ng.ini"

# Setup PHPCS & PHPCBF
RUN export HOME=/root && \
			composer global require squizlabs/php_codesniffer && \
			COMPOSER_BIN=$(composer global config --absolute bin-dir) && \
			COMPOSER_VENDOR=$(composer global config --absolute vendor-dir) && \
			ln -s "$COMPOSER_BIN/phpcs" /usr/local/bin && \
			ln -s "$COMPOSER_BIN/phpcbf" /usr/local/bin && \
			phpcs --config-set installed_paths "/opt/coding-standards,/opt/coding-standards/vendor/wp-coding-standards/wpcs"

# Setup WAPU executables
ENV PATH=/opt/wapu:$PATH

# Disable bash history file
ENV HISTFILE=/dev/null

# Trust pcotool over SSH
RUN mkdir -p ~/.ssh
RUN echo "Host *.webhosting.be\n\tStrictHostKeyChecking accept-new\n" >> /root/.ssh/config
RUN ssh-keyscan -H pcotool01.prod.ng.pco.dk >> ~/.ssh/known_hosts
RUN ssh-keyscan -H gitlab.peytz.dk >> ~/.ssh/known_hosts

##################
# IMAGE: devimg
##################
FROM base AS devimg

# Set args
ARG GITLAB_USER_LOGIN=''
ARG IMGPROXY_KEY=''
ARG IMGPROXY_SALT=''
ARG IMGPROXY_URL=''
ARG WP_ENVIRONMENT_TYPE=''

# Set Enviroment variables. use ARG to accept them from the build enviroment (Gitlab pipelines)
ENV PCO_USER=${GITLAB_USER_LOGIN}
ENV IMGPROXY_KEY=${IMGPROXY_KEY}
ENV IMGPROXY_SALT=${IMGPROXY_SALT}
ENV IMGPROXY_URL=${IMGPROXY_URL}
ENV WP_ENVIRONMENT_TYPE=${WP_ENVIRONMENT_TYPE}
ENV GITLAB_TOKEN=${GITLAB_TOKEN}
ENV SSH_AUTH_SOCK=/run/host-services/ssh-auth.sock
# ENV GITLAB_TOKEN=${GITLAB_TOKEN}
# ENV PCO_ENVIRONMENT_NAME=${CI_ENVIRONMENT_NAME}
# ENV PCO_ENVIRONMENT_URL=${CI_ENVIRONMENT_URL}
