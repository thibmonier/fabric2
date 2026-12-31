# Dépendances — sprint 7

| Story | Dépend de | Où | Traitement |
|-------|-----------|----|------------|
| US-042 | US-017, US-025, US-040 | sprints 5 et 6 | livrées ✅ |
| US-043 | US-024, US-025 | sprint 6 | livrées ✅ |
| US-044 | US-020 | sprint 6 | livrée ✅ ; après US-049 dans la lane B |
| US-045 | US-040 | sprint 6 | livrée ✅ |
| US-046 | US-010, US-019, US-020 | sprints 4 à 6 | livrées ✅ ; après la lane E (US-050, statut unique) |
| US-047 | US-010, US-040 | sprints 4 et 6 | livrées ✅ ; même lane C que US-046 (ADR-012, migration) |
| US-048 | US-009, US-020, US-039 | sprints 4 à 6 | livrées ✅ ; après l'ADR-012 et la lane B (US-049) |
| US-049 | US-020 | sprint 6 | livrée ✅ |
| US-050 | US-012, US-016, US-025 | sprints 4 à 6 | livrées ✅ |

## Dépendances externes

| Dépendance | Impact | Action |
|------------|--------|--------|
| Bon jeton Float (PO) | import Float réel | simulation conservée tant que `FLOAT_ACTIF` n'est pas posé |
| Documentation de l'API Float | contrat de l'adaptateur réel | confrontation en TASK-339, écart consigné sinon |
| Décision D5 de la finance | masquage des coûts et des marges | règle actuelle (moins de 3 personnes) maintenue |
| Validation des maquettes (PO) | écrans Staffing, Finance, besoin | maquettes produites le jour 1 |
