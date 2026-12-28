# TASK-008: Port IdentityProvider, authenticator et sessions PostgreSQL

## Métadonnées
- **ID**: TASK-008
- **US**: US-001
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-007
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Port `IdentityProvider` (Domain) et adaptateur de profil simulé. Authenticator Symfony ; sessions stockées en PostgreSQL ; cookie HttpOnly, Secure, SameSite=Lax ; session invalidée à la déconnexion ; expiration d'inactivité 30 min.

## Fichiers à créer ou modifier

- `src/Acces/Domain/IdentityProvider.php`
- `src/Acces/Infrastructure/ProfilSimuleIdentityProvider.php`
- `src/Acces/Infrastructure/Security/`
- `config/packages/security.yaml`
- `config/packages/framework.yaml`

## Critères de validation

- [x] tests unitaires de l'adaptateur
- [x] cookie conforme (test d'intégration)
- [x] CA-3 : session invalidée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
