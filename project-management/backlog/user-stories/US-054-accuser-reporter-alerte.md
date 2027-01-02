# US-054: Accuser réception d'une alerte ou la reporter

## Métadonnées
- **ID**: US-054
- **EPIC**: EPIC-004
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-049
- **Dépend de**: US-016, US-017
- **Bloque**: US-055
- **Maquette de référence**: `alertes*.html`, `alerte-detail*.html`, `accueil-chef-de-projet*.html` ; états « accusée » et « reportée » et formulaire de report à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** accuser réception d'une alerte ou la reporter à une date,
**afin** de la traiter plus tard sans la perdre de vue, et la voir revenir si la situation s'aggrave.

## Écarts admis avec la maquette

- Les maquettes n'ont ni bouton « Accuser réception » ni « Reporter » : produits en TASK UX, à valider par le PO.
- Réponse par défaut : un report dure au plus 30 jours ; l'alerte revient à la date dite, ou dès que son niveau dépasse celui du jour du report. Une alerte accusée reste visible, marquée « Accusée par … le … », et ne change pas le compte de l'en-tête (à confirmer).
- Écrans livrés (lane E) : pas d'« Historique du traitement », de colonne « Reportée par », de motif, de « Modifier la date » ni d'« Annuler l'accusé » : le modèle ne conserve ni événements, ni auteur du report, ni motif (ADR-013). Le mode « aggravée » se lit à « Aggravée depuis le report ».
- L'onglet « Closes » ramène à la carte des alertes closes de la même page (pas de page dédiée) ; l'état « reporter-erreur » du formulaire n'est pas comparable par GET. La confirmation est une notification de page (message éclair), sans le détail « 1 reportée » de l'accueil.

## Décisions du PO appliquées (partie sans écran, ADR-013)

- Report de 1 à 30 jours (date strictement future) ; l'alerte revient à la date dite, ou dès que son niveau dépasse celui du jour du report (`report_leve_le` garde la trace pour « Aggravée depuis le report »).
- Une alerte accusée reste visible et comptée ; elle passe après les non accusées de même gravité. Le directeur voit tout, reportées comprises. Levée à la demande : `DELETE /alertes/{id}/report`.
- Droit `ALERTE_TRAITER` : le chef de projet responsable seulement (403 sinon, y compris pour le directeur). Route d'accusé : `POST /api/v1/alertes/{id}/accuse-reception` (sans accent).
- Livré sans écran : boutons, formulaire, onglet « Reportées » et mentions attendent la validation des maquettes (TASK UX).

## Critères d'Acceptation

### CA-1 (nominal) : Accuser réception
```gherkin
GIVEN une alerte ouverte sur mon projet
WHEN j'appuie sur « Accuser réception »
THEN l'alerte reste dans la liste avec la mention « Accusée par moi le 05/01 » et passe après les alertes non accusées de même gravité
```

### CA-2 (nominal) : Reporter à une date
```gherkin
GIVEN une alerte ouverte sur mon projet
WHEN je la reporte au 12/01
THEN elle disparaît de la liste et de l'accueil jusqu'au 12/01, et figure sous « Reportées » avec sa date de retour
```

### CA-3 (nominal) : Retour à la date dite
```gherkin
GIVEN une alerte reportée au 12/01
WHEN l'horloge atteint le 12/01 et que l'alerte est toujours ouverte
THEN elle réapparaît dans la liste et sur l'accueil avec la mention « Reportée jusqu'au 12/01, de retour »
```

### CA-4 (nominal) : Retour si la situation s'aggrave
```gherkin
GIVEN une alerte orange reportée au 20/01
WHEN le recalcul la fait passer au rouge
THEN le report est levé et l'alerte réapparaît en rouge avec la mention « Aggravée depuis le report »
```

### CA-5 (erreur) : Date de report refusée
```gherkin
GIVEN le formulaire de report
WHEN la date est passée, absente ou à plus de 30 jours
THEN le report est refusé avec un message sur le champ, par l'écran comme par l'API (422)
```

### CA-6 (erreur) : Projet d'un autre
```gherkin
GIVEN un chef de projet qui n'est pas responsable du projet de l'alerte
WHEN il tente de l'accuser ou de la reporter, par l'écran ou par l'API
THEN l'accès est refusé (403)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Boutons et formulaire de report sur la liste, le détail et l'accueil du chef de projet, onglet « Reportées », clavier et lecteur d'écran |
| API (API Platform) | `POST /api/v1/alertes/{id}/accusé-reception`, `POST /api/v1/alertes/{id}/report`, `DELETE /api/v1/alertes/{id}/report`, mêmes handlers et voter que l'écran, RFC 9457 |
| Base de données | Colonnes `accusee_par`, `accusee_le`, `reportee_jusqu_au`, `niveau_au_report` sur `alerte`, migration réversible |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Moteur d'alertes de l'US-016 : une alerte ouverte par règle ou par échéance, niveau actualisé à chaque recalcul (`AlerteRepository::actualiser`). Le directeur voit toutes les alertes, reportées comprises, marquées comme telles.
