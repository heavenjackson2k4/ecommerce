#!/bin/sh
set -eu

: "${RECOMMENDATION_DB_PASSWORD:?RECOMMENDATION_DB_PASSWORD is required}"

case "$RECOMMENDATION_DB_PASSWORD" in
    *[!A-Za-z0-9]*)
        echo "RECOMMENDATION_DB_PASSWORD must be alphanumeric; generate it with openssl rand -hex 32." >&2
        exit 1
        ;;
esac

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql --protocol=socket --user=root <<SQL
CREATE DATABASE IF NOT EXISTS ecommerce_recommendation
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'recommendation_app'@'%' IDENTIFIED BY '${RECOMMENDATION_DB_PASSWORD}';
GRANT ALL PRIVILEGES ON ecommerce_recommendation.* TO 'recommendation_app'@'%';
SQL
