#!/bin/sh
# Démarrage de l'environnement demo sur Railway : serveur web et consommateur Messenger dans le même conteneur.
# `scheduler_default` porte l'import Float quotidien de 06:00 : sans lui, le Scheduler ne démarre jamais.
# shortcut: Railway ne partage pas de volume entre deux services, or le web dépose le CSV dans var/imports et le
# worker le lit ; un service worker séparé exigera un stockage objet (bucket S3) avant la production.
set -eu

(
    while :; do
        php bin/console messenger:consume async scheduler_default --time-limit=3600 --memory-limit=256M --no-interaction || sleep 5
    done
) &

exec frankenphp run --config /etc/frankenphp/Caddyfile
