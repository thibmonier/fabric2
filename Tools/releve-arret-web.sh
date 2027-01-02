#!/usr/bin/env bash
# Relevé automatique des arrêts du conteneur web de DÉVELOPPEMENT (TASK-482, action 3 de la rétro du sprint 8) : FrankenPHP s'est arrêté
# avec le code 139 (SIGSEGV) sans trace. À chaque arrêt, une ligne de var/arrets-web.log : évènement docker brut, ExitCode, OOMKilled,
# FinishedAt, Error de `docker inspect`, et présence de ZEND_DONT_UNLOAD_MODULES (essai de la piste php/frankenphp #2986).
# Usage : Tools/releve-arret-web.sh [--projet <nom-compose>]      (tourne jusqu'à Ctrl-C ; lancé par le service `releve-arret`, profil « diagnostic »)
# RELEVE_JOURNAL remplace le journal (tests). Aucune donnée applicative n'est lue : uniquement l'état du conteneur.
set -euo pipefail

projet=""
while [ "$#" -gt 0 ]; do
    case "$1" in
        --projet) projet="${2:?--projet exige un nom de projet compose}"; shift ;;
        *) echo "Usage : $0 [--projet <nom-compose>]" >&2; exit 2 ;;
    esac
    shift
done

journal="${RELEVE_JOURNAL:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/var/arrets-web.log}"
mkdir -p "$(dirname "$journal")"

filtres=(--filter type=container --filter event=die --filter label=com.docker.compose.service=web)
[ -z "$projet" ] || filtres+=(--filter "label=com.docker.compose.project=$projet")

releve() { # $1 identifiant du conteneur, $2 évènement brut
    local id="$1" etat env zend nature=""
    etat="$(docker inspect --format 'ExitCode={{.State.ExitCode}} OOMKilled={{.State.OOMKilled}} FinishedAt={{.State.FinishedAt}} Error={{.State.Error}}' "$id" 2>&1 || true)"
    env="$(docker inspect --format '{{json .Config.Env}}' "$id" 2>&1 || true)"
    zend="ZEND_DONT_UNLOAD_MODULES=absent"
    [[ "$env" != *ZEND_DONT_UNLOAD_MODULES=* ]] || zend="ZEND_DONT_UNLOAD_MODULES=$(sed -E 's/.*ZEND_DONT_UNLOAD_MODULES=([^",]*).*/\1/' <<< "$env")"
    [[ "$etat" != *ExitCode=139* ]] || nature=" (SIGSEGV)"
    printf '%s conteneur=%s evenement="%s" %s%s %s\n' "$(date +%Y-%m-%dT%H:%M:%S%z)" "$id" "$2" "$etat" "$nature" "$zend" >> "$journal"
}

# Le format de l'évènement « die » porte l'identifiant et le code de sortie ; le reste vient de `docker inspect`.
docker events "${filtres[@]}" --format '{{.ID}} {{.Actor.Attributes.exitCode}} {{.Action}}' | while read -r id code action; do
    releve "$id" "$id $code $action"
done
