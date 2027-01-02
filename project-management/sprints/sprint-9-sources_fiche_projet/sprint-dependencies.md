# Dépendances — sprint 9

| Story | Dépend de | Où | Traitement |
|-------|-----------|----|------------|
| US-059 | US-057, US-058, US-055 | sprint 8 | livrées ✅ (reprise : Marge perdue) |
| US-063 | US-061, US-006, US-010 | sprints précédents | livrées ✅ ; la carte (TASK-530) attend les onglets d'US-064 |
| US-064 | US-040, US-061, US-062 | sprints précédents | livrées ✅ |
| US-065 | US-001, US-003 | sprints précédents | livrées ✅ |
| US-066 | US-057, US-058, US-062, US-054 | sprint 8 | livrées ✅ |
| US-067 | US-002, US-004, US-024 | sprints précédents | livrées ✅ |
| US-068 | US-023, US-067 | sprint 6 et même sprint | US-023 livrée ✅ ; US-067 dans le sprint (lane C avant lane D) |
| US-069 | US-067, US-062, US-004 | sprints précédents et même sprint | US-062 et US-004 livrées ✅ ; US-067 dans le sprint |
| US-070 | US-040, US-060 | sprints précédents | livrées ✅ |
| US-071 | US-067, US-002, US-004 | sprints précédents et même sprint | hors engagement ; attend US-067 et l'exemple d'export Everwin |

## Dépendances externes

| Dépendance | Impact | Action |
|------------|--------|--------|
| Export CSV « people » de Float (PO) | fixtures fictives calquées sur son format (US-067) | exemple fourni le 02/01/2027, jamais versionné |
| Exemple d'export Everwin des temps par personne et par projet (PO) | US-071 (hors engagement) | à fournir plus tard ; US-071 en attente |
| Validation des 7 maquettes (PO) | écrans d'US-059, 063, 064, 067, 068, 069, 070 | maquettes produites dès le jour 1 |
| Worker `scheduler_default` sur demo | contrôle horaire des alertes | à revérifier à la démonstration |
| Jeton Float (PO) | sans objet : API remplacée par l'import CSV | US-043 close, TASK-344 annulée |
