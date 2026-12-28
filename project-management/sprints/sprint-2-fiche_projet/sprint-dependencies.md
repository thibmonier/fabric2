# Dépendances — sprint 2

| Story | Dépend de | Où | Traitement |
|-------|-----------|----|------------|
| US-004 | US-002 | sprint 1 | done |
| US-005 | US-002 (et US-004, même `ImporterLot`) | sprint 1 / même sprint | ordonner après US-004 |
| US-021 | US-001 | sprint 1 | done |
| US-006 | US-003 | sprint 1 | done |
| US-007 | US-006 | même sprint | ordonner dans le sprint |
| US-008 | US-006 | même sprint | ordonner dans le sprint |

## Dépendances externes

| Dépendance | Impact | Action |
|------------|--------|--------|
| Formules et seuils du CDC §10 non validés par la finance | valeurs affichées | formules isolées, recalculables (ADR-003) |
| Seuil de masquage (moins de 3 personnes) à confirmer par la finance (D5) | marges visibles par le CP | seuil paramétré |
