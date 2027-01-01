### Modifié

- TASK-377 : `Tools/creer-worktree-lane.sh` consigne la base de chaque lane dans `var/lanes.log` ; `Tools/fusionner-lane.sh` refuse une lane dont la base n'est pas celle enregistrée (`--outrepasser-base=<motif>`, journalisé).
- TASK-378 : `Tools/fusionner-lane.sh` refuse une lane d'écran sans `var/mobile/comparaison/<lane>/rapport.md` (clair et sombre, produit sur sa tête) ; `Tools/verifier-mobile.sh --maquette --lane=<lane>` le produit.
- TASK-379 : `Tools/modele-rapport-audit.md` et règle du rapport partiel au premier tiers du budget de tours, dans la DoD et le README du suivi de projet.
