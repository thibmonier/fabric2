# US-040 : Fiche projet alignée sur la maquette, sous-écrans dédiés

- **Epic**: EPIC-005
- **Points**: 8
- **Priorité**: Must
- **Sprint**: à planifier (sprint 6)
- **Origine**: revue des écarts aux maquettes avant la clôture du sprint 5 (30/12/2026)

## User Story

En tant que chef de projet, je veux une fiche projet conforme à la maquette validée, afin de lire l'essentiel d'un coup d'œil et d'accéder aux détails par des écrans dédiés.

## Constat

La maquette (`design/maquettes/fiche-projet.html`) présente 4 indicateurs, le graphique d'atterrissage et les barres de staffing en tête, puis l'échéancier, le calcul de marge et les notes. Elle renvoie la saisie du reste à faire, le fil de notes, l'échéancier, le staffing et l'arbitrage vers des écrans dédiés (`saisie-reste-a-faire.html`, `fil-notes.html`, `echeancier-projet.html`, `staffing-projet.html`, `arbitrage.html`). L'application empile 12 sections sur une seule page, et l'indicateur « Facturé » affiche « Indisponible » malgré l'échéancier.

## Critères d'acceptation

```gherkin
Scénario: CA-1 la fiche suit la maquette
  Étant donné un projet du jeu fictif
  Quand le chef de projet ouvre sa fiche
  Alors il voit les 4 indicateurs, puis l'atterrissage et le staffing, puis l'échéancier, le calcul de marge et les notes, dans l'ordre de la maquette

Scénario: CA-2 les détails ont leurs écrans
  Quand il suit les liens de la fiche
  Alors la saisie du reste à faire, le fil de notes, l'échéancier, le staffing et l'arbitrage s'ouvrent chacun sur l'écran de sa maquette

Scénario: CA-3 l'indicateur facturé est alimenté
  Étant donné un projet avec des échéances facturées
  Alors l'indicateur « Facturé » affiche le montant facturé et sa part du contrat

Scénario: CA-4 parité et droits inchangés
  Alors l'API renvoie les mêmes données que les écrans, avec les mêmes droits et le même masquage des coûts (US-008)
```
