# ADR-014 — Reste à faire ventilé par profil et confrontation par profil

- **Statut** : Accepté (réponses par défaut validées par le PO le 02/01/2027, sprint 9)
- **Date** : 2027-01-02
- **Références** : US-063, US-061, US-006, FR-042, FR-003, ADR-012 (écrans staffing), décisions du PO du 02/01/2027 (question 2)

## Contexte

La confrontation de l'US-061 compare le staffing du projet à un seul reste à faire (la somme des lots). Le PO veut la confrontation profil par profil de la maquette :
il faut donc un reste à faire ventilé par profil. La table `reste_a_faire` porte déjà `profil_code` (nullable) ; la somme du projet (`DbalSourceFaits`) additionne déjà la dernière saisie de chaque couple (lot, profil).

## Décision

1. **Saisie** par lot **et** profil. Le profil est un code du référentiel des profils (`RessourcesLecture::profils()`, celui des besoins) ; un profil inconnu ou des jours négatifs sont refusés (422, message sur le champ `profil` ou `jours`), par l'écran comme par l'API.
2. **La dernière saisie de chaque couple (lot, profil) fait foi.** L'historique reste en ajout seul.
3. **Une saisie par profil sur un lot remplace la saisie sans profil du lot** : dès qu'un lot a une saisie avec profil, ses saisies sans profil ne comptent plus. Partout (écran, API, atterrissage, faits quotidiens), une seule règle.
4. **Non ventilé** : l'historique sans profil d'un lot sans saisie par profil reste une ligne « Non ventilé », jamais répartie d'office. Une ligne à 0 j n'est pas affichée (rien à ventiler).
5. **Profil des affectations** = `collaborateur.profil_code`. Une affectation sans profil tombe dans une ligne « Sans profil ».
6. **Écart et date de fin par profil** : `EcartStaffing` et `FinResultante` (US-061) sont appliquées à chaque profil sur ses propres affectations (26 semaines, fermes et provisoires), sans extrapolation : « non couvert » quand le cumul n'atteint pas le reste à faire.
7. **Profil sans reste à faire saisi** : ligne « Reste à faire non saisi » (reste, écart et fin à `null`), jamais zéro.
8. **Total du projet** : somme des profils dont le reste à faire est saisi, plus le non ventilé, confrontée aux affectations de ces profils. Un profil sans reste à faire n'y entre pas. Quand aucun profil n'est saisi (historique entièrement non ventilé), le total reprend toutes les affectations, comme la confrontation globale de l'US-061 (conservée telle quelle dans l'API).
9. **API** : `GET /api/v1/projets/{id}/staffing` ajoute `confrontationParProfil` (`profils[]`, `nonVentile`, `total`) ; `POST /api/v1/lots/{lotId}/restes-a-faire` accepte `profil`. Mêmes handlers et même voter que l'écran ; 404 hors périmètre.

## Alternatives écartées

- **Répartition au prorata des affectations** : invente des chiffres que personne n'a saisis.
- **Un profil unique par lot** : trop rigide, un lot mêle plusieurs profils.

## Conséquences

- Index `(lot_id, profil_code, saisi_le DESC)` sur `reste_a_faire`, aucune colonne nouvelle.
- `shortcut` : la saisie sans profil reste acceptée par l'API sur un lot déjà ventilé ; elle est ignorée (règle 3) ; à refuser si les clients s'en plaignent.
- Les écrans (saisie par lot et profil, carte de confrontation) suivent la maquette validée et les onglets de la fiche projet (TASK-523, 528, 530).
