# Sprint 3 — Alignement sur les maquettes

## Informations

| Attribut | Valeur |
|----------|--------|
| Numéro | 3 |
| Début | 2026-12-29 |
| Fin | 2027-01-08 |
| Durée | 8 jours ouvrés (1er janvier férié) |
| Capacité | 30 points (vélocité du sprint 2 : 29) |
| Engagement | 56 points, 12 stories, 57 tâches, ~118 h : dépassement assumé par le PO |

## Sprint Goal

> « Chaque écran livré reprend la coque, les composants et la mise en page des maquettes, dans les deux thèmes, et les écrans sans maquette en ont une dans la charte. »

## Pourquoi ce sprint

Les écrans des sprints 1 et 2 s'écartent nettement des maquettes (`design/maquettes/`). Décisions du PO du 2026-12-28 :
- coller aux maquettes sauf si la conception l'empêche ;
- compléter les maquettes manquantes dans la charte ;
- navigation par la barre latérale verticale des maquettes ;
- menu utilisateur avec « Mon compte » et « Se déconnecter » ;
- front construit avec Symfony UX (Twig Components, Turbo, Stimulus, Live Components).

L'alignement passe avant le métier : y revenir plus tard coûterait davantage. Les stories métier prévues ici glissent d'un sprint (sprint 4 « suivi hebdo »).

## Definition of Done (rappel)

DoD du projet (`project-management/definition-of-done.md`), plus, pour chaque story d'écran :
- comparaison côte à côte avec la maquette en clair et en sombre, écarts justifiés listés dans la fiche ;
- aucun `style=` dans `templates/` (CSP `style-src 'self'`) ;
- axe-core sans violation dans les deux thèmes ;
- console sans violation CSP.

## Sprint Backlog (ordre d'exécution)

| Ordre | ID | Titre | Points | Dépend de |
|-------|----|-------|--------|-----------|
| 1 | US-026 | Compléter les maquettes manquantes dans la charte | 3 | - |
| 2 | US-027 | Fondations du front : polices, CSS par composant, Turbo | 5 | - |
| 3 | US-028 | Barre latérale conforme aux maquettes | 3 | US-027 |
| 4 | US-029 | En-tête et menu utilisateur | 3 | US-026, US-027 |
| 5 | US-030 | Composants de la charte | 5 | US-027 |
| 6 | US-031 | Liste des projets conforme à la maquette | 8 | US-029, US-030 |
| 7 | US-032 | Fiche projet conforme à la maquette | 8 | US-026, US-030 |
| 8 | US-033 | Saisie du reste à faire en tableau unique | 5 | US-032 |
| 9 | US-034 | Historique du reste à faire par lot | 3 | US-033 |
| 10 | US-035 | Accueils chef de projet et directeur conformes aux maquettes | 5 | US-030 |
| 11 | US-036 | Connexion, accueil administrateur, imports et correspondances dans la charte | 5 | US-026, US-030 |
| 12 | US-037 | Mon compte | 3 | US-026, US-029 |

**Total engagé : 56 points.** Ce qui n'est pas terminé le 2027-01-08 passe en tête du sprint 4, sans coupe de périmètre.

## Contraintes de conception

- CSP `style-src 'self'` : les styles inline des maquettes deviennent des classes CSS, sur les seuls tokens de `assets/styles/theme.css`.
- Polices auto-hébergées (pas de Google Fonts).
- Données absentes (santé, jalon, facturé, staffing, alertes, historique 8 semaines) : état vide explicite, jamais de chiffre inventé ; aucun graphique ce sprint (US-022 au sprint 4).
- Masquage US-008 : aucune marge ni aucun euro quand la marge est masquée.
- Attributs `data-*` des tests et blocs « Détail de la formule » conservés.

## Risques Identifiés

| Risque | Probabilité | Impact | Mitigation |
|--------|-------------|--------|------------|
| 56 points pour 30 de capacité | Haute | Moyen | Ordre strict coque → écrans ; débordement en tête du sprint 4 |
| Turbo Drive casse le thème, la session ou la CSP | Moyenne | Haut | `data-turbo="false"` ciblés, test CSP de la barre de progression, suite Behat rejouée |
| Conflits entre workers sur la coque et le CSS | Moyenne | Moyen | Un worker pour US-027 à US-030, écrans en séquence, CSS découpé par composant |
| Maquettes de US-026 validées tard | Moyenne | Moyen | US-036 et US-037 en fin de sprint ; validation demandée dès publication |
| Refonte du Live Component de saisie du RAF | Moyenne | Moyen | Tests Behat RAF et parité écran/API conservés |

## Références

- Analyse d'écarts : synthèse dans la revue du sprint 2 ; détail par écran dans chaque fiche US (section « Écarts admis »).
- Maquettes : `design/maquettes/`, canvas « Maquettes v0 » (https://claude.ai/artifact/R24xf4PKSbAeMUfLWfeaLj).
- Tâches : [tasks/README.md](tasks/README.md).
