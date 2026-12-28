#!/bin/sh
# Démarrage de l'environnement demo sur Railway : serveur web et consommateur Messenger dans le même conteneur.
# shortcut: Railway ne partage pas de volume entre deux services, or le web dépose le CSV dans var/imports et le
# worker le lit ; un service worker séparé exigera un stockage objet (bucket S3) avant la production.
set -eu

(
    while :; do
        php bin/console messenger:consume async --time-limit=3600 --memory-limit=256M --no-interaction || sleep 5
    done
) &

exec frankenphp run --config /etc/frankenphp/Caddyfile
