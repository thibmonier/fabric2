### Ajouté

- US-067 : une purge horaire supprime le fichier CSV brut conservé pour le rejeu 7 jours après son dépôt (il contient le champ Notes et les motifs d'absence de Float) ; au-delà, le rejeu demande un nouveau dépôt avec un message qui le dit.

### Modifié

- US-070 : la zone cliquable de chaque élément de la préparation du point fait au moins 44 px (le libellé porte la case).
- US-070 : la fiche de la story renvoie aux maquettes `preparation-point*.html` et consigne la mesure à 375 px.

### Corrigé

- US-070 : la préparation du point et la synthèse du point hebdomadaire (US-025) restituent les vrais noms à l'écran, dans l'API et dans la note publiée, au lieu des codes envoyés à l'IA (COL1, PROJET, CLIENT).

### Sécurité

- US-070 : chaque source envoyée à l'IA est délimitée par une balise et déclarée comme donnée, jamais comme instruction ; les chevrons saisis sont neutralisés.
- US-025 : les adresses e-mail, les liens et les numéros de téléphone sont masqués avant l'envoi à l'IA, comme les noms et les chiffres (ADR-011).
- US-002 : les saisies reprises dans les messages « type inconnu » et « source inconnue » sont bornées à 50 caractères ; l'organisation du préambule Float est bornée à 200.
