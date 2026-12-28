# ADR-005 — Hébergement : Railway pour la démonstration, production à trancher

- **Statut** : Proposé
- **Date** : 2026-12-28
- **Références** : CDC §13 (ADR-05), D3, NFR-013, NFR-014, CR-05, CR-11, [analysis/research-summary.md](../../project-management/analysis/research-summary.md)

## Contexte

Le CDC propose Railway. La recherche montre que Railway stocke ses journaux aux États-Unis, les garde 90 jours sans
possibilité de suppression et ne prend aucun engagement contractuel de traitement limité à l'Union européenne ; aucune
attestation ISO 27001 n'a été trouvée. Le prototype n'utilise que des données fictives ; la production traitera des
données financières et RH réelles de Conserto, dans le périmètre ISO 27001.

## Décision

- **Démonstration (lot 0)** : Railway, avec trois services (web, worker, PostgreSQL), uniquement avec le jeu fictif.
  Aucun secret réel, aucune donnée réelle, aucune clé d'IA liée à un contrat Conserto.
- **Production** : non décidée. L'application reste portable : une image Docker standard, configuration par variables
  d'environnement, PostgreSQL comme seule dépendance. Critères de choix : hébergement et journaux dans l'UE,
  engagement contractuel (DPA), attestation ISO 27001 ou intégration à l'infrastructure de Conserto, sauvegardes avec
  perte maximale de 24 h et rétablissement en 1 jour ouvré (CDC §13).

## Alternatives

| Option | État |
|--------|------|
| Railway en production | peu probable : critères UE et ISO 27001 non remplis à ce jour |
| Hébergeur européen certifié (Clever Cloud, Upsun, Scaleway…) | à comparer au moment de D3 |
| Infrastructure de Conserto | à étudier avec la DSI |

## Conséquences

- ✅ Démonstration rapide et peu coûteuse ; aucun verrouillage grâce à l'image Docker portable.
- ⚠️ Le passage aux données réelles est bloqué tant que D3 n'est pas tranché (bloquant pour le lot 1).
- ⚠️ Cet ADR sera remplacé par une décision « Acceptée » au moment de D3.
