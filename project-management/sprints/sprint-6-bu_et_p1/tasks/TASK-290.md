# TASK-290: Client Float en lecture seule : port, verbe unique, simulé

## Métadonnées
- **ID**: TASK-290
- **US**: US-024
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-247, TASK-288
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Test rouge d'abord. Port `AffectationsFloat` (Integration/Domain) ; adaptateur HTTP sur `symfony/http-client` enveloppé d'un décorateur `ClientGetSeulement` qui lève `VerbeInterdit` pour tout verbe autre que GET avant l'envoi (CA-4, test qui tente POST, PUT, PATCH, DELETE) ; URL de base fixée en configuration (aucune URL fournie par l'utilisateur : SSRF) ; pagination jusqu'à la dernière page (CA-3) ; 401 → `JetonFloatRefuse` sans le jeton dans le message ni les journaux ; adaptateur simulé `AffectationsFloatSimulees` alimenté par un jeu JSON fictif cohérent avec le jeu fictif existant.

## Fichiers à créer ou modifier

- `src/Integration/Domain/AffectationsFloat.php`
- `src/Integration/Infrastructure/Float/FloatHttpAffectations.php`
- `src/Integration/Infrastructure/Float/ClientGetSeulement.php`
- `src/Integration/Infrastructure/Float/AffectationsFloatSimulees.php`
- `fixtures/float/affectations.json`
- `tests/Unit/Integration/Infrastructure/Float/`

## Critères de validation

- [ ] CA-3, CA-4 et CA-5 prouvés par tests (MockHttpClient)
- [ ] jeton absent des messages et des journaux (testé)
- [ ] aucune requête réseau réelle en test

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
