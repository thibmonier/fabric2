# Dépendances — sprint 8

| Story | Dépend de | Où | Traitement |
|-------|-----------|----|------------|
| US-051 | US-044, US-046, US-048 | sprints précédents | livrées ✅ |
| US-052 | US-043 | sprints précédents | livrées ✅ |
| US-053 | US-046, US-047, US-048 | sprints précédents | livrées ✅ |
| US-043 | US-024, US-025 | sprint 6 | livrées ✅ ; TASK-344 bloquée (jeton Float) |
| US-054 | US-016, US-017 | sprints précédents | livrées ✅ |
| US-055 | US-054, US-056 | sprints précédents | livrées ✅ |
| US-056 | US-016 | sprints précédents | livrées ✅ |
| US-057 | US-003, US-006, US-008, US-046 | sprints précédents | livrées ✅ |
| US-058 | US-046, US-048, US-057 | sprints précédents | livrées ✅ |
| US-059 | US-057, US-058, US-055 | sprints précédents | livrées ✅ |
| US-060 | US-040, US-014, US-013 | sprints précédents | livrées ✅ |
| US-061 | US-010, US-006, US-047 | sprints précédents | livrées ✅ |
| US-062 | US-002, US-006, US-010 | sprints précédents | livrées ✅ |

## Dépendances externes

| Dépendance | Impact | Action |
|------------|--------|--------|
| Jeton Float valide (PO) | essai réel Float (TASK-344) | simulation conservée, `FLOAT_ACTIF` non posé |
| Validation des 8 maquettes (PO) | écrans des paquets A, B, C | maquettes produites dès le jour 1 |
| Worker `scheduler_default` sur demo | contrôle horaire des alertes (US-056) | vérifié au jour 1 de la lane B |
| Crédit Anthropic (PO) | synthèse IA réelle sur demo | crédit ajouté le 01/01/2027 |
| Décision D5 de la finance | masquage des coûts et des marges | règle actuelle maintenue |
