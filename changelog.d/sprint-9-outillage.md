### Ajouté

- TASK-480 : les migrations en retard sont appliquées au démarrage du service web de développement (`MIGRATIONS_AUTO=0` pour désactiver, jamais sur demo ni en production).
- TASK-481 : tableau « Comparaison à la maquette » (écrans non livrés compris) dans la fiche de chaque story d'écran ; `Tools/fusionner-lane.sh` refuse une lane d'écran dont la fiche n'a pas le tableau complet.
- TASK-482 : `Tools/releve-arret-web.sh` relève chaque arrêt du conteneur web de développement (code de sortie, OOM) dans `var/arrets-web.log` ; essai de `ZEND_DONT_UNLOAD_MODULES=1` via `compose.diagnostic-139.yaml`.
