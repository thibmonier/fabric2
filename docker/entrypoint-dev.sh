#!/usr/bin/env bash
# Point d'entrée du service web de DÉVELOPPEMENT (compose.yaml) : applique les migrations en retard avant de lancer le serveur,
# pour qu'un merge ne laisse pas la base locale en retard (erreur SQL « colonne absente », TASK-480).
# - uniquement au lancement du serveur (`frankenphp run`) : `docker compose run --rm web <commande>` n'est pas ralenti ;
# - un échec de migration arrête le conteneur avec un message clair (pas de serveur sur une base incohérente) ;
# - MIGRATIONS_AUTO=0 désactive ; jamais en demo ni en production (Railway migre en preDeploy, `.railway/railway.ts`).
# CONSOLE remplace la console Symfony (tests).
set -euo pipefail

migrer_si_dev() {
    [ "${MIGRATIONS_AUTO:-1}" = 1 ] || { echo "Migrations automatiques désactivées (MIGRATIONS_AUTO=0)."; return 0; }
    case "${APP_ENV:-dev}" in dev | test) ;; *) return 0 ;; esac
    echo "Migrations : application des migrations en retard…"
    if ! ${CONSOLE:-php bin/console} doctrine:migrations:migrate --no-interaction --allow-no-migration; then
        echo "ECHEC de la migration : le serveur ne démarre pas. Corrige la migration, ou MIGRATIONS_AUTO=0 pour démarrer quand même." >&2
        exit 1
    fi
}

if [ "${1:-}" = frankenphp ] && [ "${2:-}" = run ]; then
    migrer_si_dev
fi
exec "$@"
