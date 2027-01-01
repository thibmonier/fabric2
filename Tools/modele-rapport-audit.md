# Rapport d'audit — <axe : sécurité | technique | …>

Modèle commun des audits de pré-clôture (TASK-379). À copier dans `var/audits/<sprint>-<axe>.md`, à créer **avant le premier tiers du budget de tours** puis à compléter. Un audit qui s'arrête sans rapport est relancé sur le reste du périmètre (`Non vérifié`).

- **Sprint** : <sprint-N>
- **Auteur** : <agent>
- **État** : partiel | complet
- **Tours consommés** : <n> sur <budget>

## Périmètre lu

Fichiers, répertoires ou parcours réellement ouverts (un par ligne). Ce qui n'est pas listé ici n'a pas été lu.

- `<chemin>` : <ce qui a été examiné>

## Constats

Classés par gravité décroissante. Un constat = fichier:ligne, risque, correctif proposé.

### Critique ou haute

- <fichier:ligne> — <constat> — <correctif>

### Moyenne

### Basse

Aucun constat dans une catégorie : l'écrire (« Aucun »), ne pas la supprimer.

## Non vérifié

Ce qui reste à auditer (périmètre non lu, hypothèse non testée, outil indisponible). Un audit partiel y liste le périmètre restant : il sert de consigne à la relance.

- <élément> — <raison>
