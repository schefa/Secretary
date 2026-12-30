# syntax=docker/dockerfile:1
#
# Single multi-stage Dockerfile for the two Joomla images of the local
# development stack (deploy/compose.yml). Build one by selecting its stage
# with --target, e.g.
#   docker build --target joomla --build-arg JOOMLA_VERSION=6.2.2 \
#     -t joomla:6.2.2 .
# JOOMLA_VERSION has no default: it is set in .env, and `make build/*` and
# deploy/compose.yml pass it on.
#
# Stages / targets:
#   base     Joomla 6 on PHP 8.3, installation/ intact. Tagged
#            joomla-base:<version>. Runs the blank site `joomla`
#            (joomla.localhost), whose web installer is for trying a packaged
#            zip, and is the image `make lint` and `make test` run in.
#   joomla   base without installation/, plus mPDF and joomla-finalise-update.
#            Tagged joomla:<version>, also the name of Docker Hub's official
#            image (hence `pull_policy: build` in compose). Runs the dev site
#            `dev` (joomla-dev.localhost) with Secretary bind-mounted.
#   e2e      joomla with the installer back, plus Dompdf. Tagged
#            joomla-e2e:<version>. Runs the throwaway sites of `make e2e`
#            (tests/e2e).

# ─────────────────────────────────────────────────────────────────────────────
# base - Joomla 6 with its web installer
# ─────────────────────────────────────────────────────────────────────────────
FROM php:8.3-apache AS base

# Required - no default. The build fails fast without it. Dotted release
# number (e.g. 6.2.2); it doubles as the image tag, see `make build/joomla`.
ARG JOOMLA_VERSION

RUN apt-get update && \
    apt-get install -y --no-install-recommends \
        wget bzip2 libpng-dev libjpeg-dev libfreetype6-dev libzip-dev unzip && \
    docker-php-ext-configure gd --with-freetype --with-jpeg && \
    docker-php-ext-install gd mysqli calendar zip && \
    rm -rf /var/lib/apt/lists/*

# The full package of the joomla-cms GitHub release, whose tag is the dotted
# release - the same file downloads.joomla.org serves, and a download source
# Joomla's own update feed lists. downloads.joomla.org redirects to
# update.joomla.org, which broke off the TLS connection on 2026-12-13 (and
# answered 521 on 2026-10-21), failing every build.
RUN : "${JOOMLA_VERSION:?required build arg, e.g. --build-arg JOOMLA_VERSION=6.2.2}" && \
    wget -O /tmp/joomla.tar.gz "https://github.com/joomla/joomla-cms/releases/download/${JOOMLA_VERSION}/Joomla_${JOOMLA_VERSION}-Stable-Full_Package.tar.gz" && \
    rm -rf /var/www/html/* && \
    tar -xzf /tmp/joomla.tar.gz -C /var/www/html && \
    rm /tmp/joomla.tar.gz

RUN a2enmod rewrite

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY ./deploy/joomla-dev/apache.conf /etc/apache2/sites-available/000-default.conf

# German (de-DE) language pack from the official J!German team, matching
# JOOMLA_VERSION - downloaded rather than vendored so the repo doesn't need a
# full Joomla checkout and a fresh clone can build this image standalone.
# J!German tags releases "<joomla-version>v<n>" (v2, v3, ... for hotfixes to
# the same Joomla version) - the API lookup picks the latest such tag rather
# than assuming v1, since that suffix isn't predictable ahead of time.
RUN JOOMLA_LANG_TAG="$(wget -qO- "https://api.github.com/repos/joomlagerman/joomla/tags" | \
        grep -o "\"name\": *\"${JOOMLA_VERSION}v[0-9]*\"" | head -1 | grep -o "${JOOMLA_VERSION}v[0-9]*")" && \
    : "${JOOMLA_LANG_TAG:?no joomlagerman/joomla release tag found for JOOMLA_VERSION=$JOOMLA_VERSION}" && \
    wget -O /tmp/de-DE.zip "https://github.com/joomlagerman/joomla/releases/download/${JOOMLA_LANG_TAG}/de-DE_joomla_lang_full_${JOOMLA_LANG_TAG}.zip" && \
    mkdir -p /var/www/html/administrator/language/de-DE /var/www/html/language/de-DE /var/www/html/api/language/de-DE && \
    unzip -p /tmp/de-DE.zip admin_de-DE.zip > /tmp/admin_de-DE.zip && unzip -q /tmp/admin_de-DE.zip -d /var/www/html/administrator/language/de-DE && \
    unzip -p /tmp/de-DE.zip site_de-DE.zip > /tmp/site_de-DE.zip && unzip -q /tmp/site_de-DE.zip -d /var/www/html/language/de-DE && \
    unzip -p /tmp/de-DE.zip api_de-DE.zip > /tmp/api_de-DE.zip && unzip -q /tmp/api_de-DE.zip -d /var/www/html/api/language/de-DE && \
    rm -f /tmp/de-DE.zip /tmp/admin_de-DE.zip /tmp/site_de-DE.zip /tmp/api_de-DE.zip

# logs/ is not in the Joomla tarball but configuration.php points $log_path
# there, and compose mounts a volume over it. Docker seeds a fresh volume from
# the image, so the directory has to exist here with the right owner - otherwise
# the mount point is created root-owned and Joomla cannot write its log.
RUN mkdir -p /var/www/html/logs && \
    groupadd -r -g 1000 schefa && \
    useradd -r -g schefa -u 1000 -d /var/www/html -s /bin/bash schefa && \
    chown -R schefa:schefa /var/www/html && \
    echo "schefa ALL=(ALL) NOPASSWD: /usr/local/bin/apache2-foreground" >> /etc/sudoers

EXPOSE 80

CMD ["apache2-foreground"]

# ─────────────────────────────────────────────────────────────────────────────
# joomla - base without the installer, for the dev site
# ─────────────────────────────────────────────────────────────────────────────
FROM base AS joomla

ARG MPDF_VERSION=v8.2.4
USER schefa
RUN mkdir -p /var/www/html/libraries/mpdf-lib && \
    cd /var/www/html/libraries/mpdf-lib && \
    composer require mpdf/mpdf:${MPDF_VERSION} --no-interaction --optimize-autoloader

RUN rm -rf /var/www/html/installation

# The database half of a core update, for when the image brings a newer
# release than the database records; bootstrap-dev.sh runs it on every `make up`.
COPY --chmod=755 ./deploy/scripts/finalise-update.php /usr/local/bin/joomla-finalise-update

# ─────────────────────────────────────────────────────────────────────────────
# e2e - the sites of the end-to-end tests
# ─────────────────────────────────────────────────────────────────────────────
# Each run installs Joomla itself, so the installer has to be there. Apache
# starts as root, as in the base image, and serves as the files' owner, so that
# Joomla's extension installer can write them.
FROM joomla AS e2e

COPY --from=base --chown=schefa:schefa /var/www/html/installation /var/www/html/installation

# The other PDF library the settings offer. Not older than the one dompdf.php asks for.
ARG DOMPDF_VERSION=v3.1.6
USER schefa
RUN mkdir -p /var/www/html/libraries/dompdf-lib && \
    cd /var/www/html/libraries/dompdf-lib && \
    composer require dompdf/dompdf:${DOMPDF_VERSION} --no-interaction --optimize-autoloader

ENV APACHE_RUN_USER=schefa APACHE_RUN_GROUP=schefa
USER root
