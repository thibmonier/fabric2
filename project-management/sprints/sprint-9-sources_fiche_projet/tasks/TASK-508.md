# TASK-508: ADR-015 : import de l'export CSV « people » de Float à la place de l'API

## Métadonnées
- **ID**: TASK-508
- **US**: US-067
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Décisions : format constaté (préambule de 4 lignes, en-tête à 8 colonnes fixes puis semaines « 28 Dec 2026 », lignes personne / SCHEDULED / CAPACITY / vide) ; 8 h = 1 j ; semaine du lundi ; tout est « ferme » ; colonne Task ignorée ; SCHEDULED et CAPACITY contrôlent sans être importées ; absences « Absence » et « SIRH » sans motif ; date d'export = fraîcheur ; rejeu idempotent ; taille maximale et type du fichier ; alternatives écartées (API avec jeton, saisie manuelle). Amende ADR-010 et ADR-011 : l'API Float reste disponible derrière `FLOAT_ACTIF`, désactivée. À valider avec le PO.

## Fichiers à créer ou modifier

- `docs/adr/ADR-015-import-csv-float-people.md`
- `docs/adr/ADR-010-connecteur-float.md`
- `docs/adr/ADR-011-connecteurs-externes.md`
- `project-management/backlog/user-stories/US-067-import-csv-float-people.md`

## Critères de validation

- [ ] ADR-015 au statut accepté
- [ ] réponses par défaut validées par le PO

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
