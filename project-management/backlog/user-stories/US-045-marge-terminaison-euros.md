# US-045: Montant de la marge à terminaison sur la fiche projet

## Métadonnées
- **ID**: US-045
- **EPIC**: EPIC-002
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 1
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-004
- **Dépend de**: US-040
- **Bloque**: -
- **Maquette de référence**: `fiche-projet.html`, `fiche-projet-sombre.html`, `fiche-projet-marge-masquee*.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** que la ligne « Marge à terminaison » du calcul de la marge donne le montant en euros avec le pourcentage,
**afin** de mesurer la marge perdue en euros comme dans la maquette (« 57 200 € · 27,9 % »).

## Écarts admis avec la maquette

- Aucun écart attendu : le montant remplace le pourcentage seul, au format de la fiche (euros sans centimes, espace insécable).

## Critères d'Acceptation

### CA-1 (nominal) : Montant et pourcentage
```gherkin
GIVEN un projet au forfait avec un contrat, un consommé et un reste à faire valorisés
WHEN le directeur ouvre la fiche projet
THEN la ligne « Marge à terminaison » affiche le montant en euros puis le pourcentage
```

### CA-2 (alternatif) : Marge masquée
```gherkin
GIVEN les coûts masqués pour ce profil
WHEN la fiche s'affiche
THEN ni montant ni pourcentage n'apparaissent, comme les autres lignes de marge
```

### CA-3 (alternatif) : Reste à faire non valorisé
```gherkin
GIVEN un projet sans coût de profil connu
WHEN la fiche s'affiche
THEN la ligne indique « Non disponible » et jamais zéro
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Ligne « Marge à terminaison » de `FicheIndicateurs` / calcul de la marge |
| API (API Platform) | `GET /api/v1/projets/{id}/indicateurs` expose le montant, masqué avec la marge |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Écart admis consigné dans `US-040-fiche-projet-maquette.md`. Le montant existe déjà dans `MargeATerminaison` (Statistiques) : il s'agit de l'exposer.

## Réalisation (sprint 7)

- **Domaine** : `MargeATerminaison::montant()` (même base que le pourcentage : contrat − consommé − reste à faire − achats), nul si le contrat ou un coût manque. `IndicateurCalcule` porte le `montant` (nul comme la valeur) ; `MargesProjet` le renseigne, et le masque le vide avec la marge (aucune requête SQL de plus).
- **API** : `GET /api/v1/projets/{id}/indicateurs` ajoute `marges.aTerminaison.montant` (euros, deux décimales ; nul si masqué ou non calculable). Le schéma OpenAPI est inchangé (objets libres).
- **Écran** : la ligne « Marge à terminaison » du calcul de la marge affiche « 58 000 € · 58,0 % » (filtres `euros` et `pourcentage`, espaces insécables) ; « non calculable » sinon ; masquée : la carte entière l'est, aucun euro. L'écart admis de l'US-040 est retiré.
- **Écarts admis** : aucun. La carte KPI « Marge à terminaison » garde ses libellés propres (écart consigné à l'US-040).
