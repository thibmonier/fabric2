# Conception de la sécurité — prototype

Référence : [tech-spec.md](../tech-spec.md) § 7, règle projet `11-security`, OWASP Top 10:2025, CDC §3 (droits) et SEC/IAG.

## 1. Modélisation des menaces (STRIDE, prototype)

| Menace | Actif | Scénario | Parade |
|--------|-------|----------|--------|
| Usurpation | session | réutilisation d'un cookie | `HttpOnly`, `Secure`, `SameSite=Lax`, expiration 30 min d'inactivité, régénération à la connexion |
| Altération | imports | CSV forgé (injection de formule, valeurs hors bornes) | validation de schéma, bornes, rejet des cellules commençant par `= + - @` à l'export |
| Répudiation | RAF, points, arbitrages | contestation d'une saisie | historisation auteur + date en ajout seul (NFR-021) |
| Divulgation | coût individuel | déduction par différence de deux totaux | `PolitiqueMasquage` centralisée, tests de déduction |
| Divulgation | projets d'un autre CP | appel direct de l'API | voters, refus par défaut, tests écran et API |
| Divulgation | contenu envoyé à l'IA | noms, chiffres réels | pseudonymisation, données fictives, fonction coupable |
| Déni de service | imports, IA | fichiers volumineux, appels en boucle | 10 Mo max, 5 imports/h, 20 synthèses/jour, traitement asynchrone |
| Élévation | Float | écriture par le connecteur | client qui refuse tout verbe ≠ GET avant l'envoi (FR-032) |

## 2. Authentification

- Prototype : 3 profils simulés (CP, DP, administrateur) sélectionnés sur une page réservée aux environnements `dev` et
  `demo`. La route est absente du routage en `prod` (test automatisé).
- Session serveur stockée en PostgreSQL ; pas de jeton dans le stockage du navigateur.
- Port `IdentityProvider` : le lot 1 branche OIDC avec double authentification (SEC-01) ; les voters ne changent pas.
- Comptes locaux éventuels au lot 1 : Argon2id (128 Mio, t ≥ 3, p = 1), 15 caractères minimum, mots de passe compromis
  refusés.

## 3. Autorisation

- Refus par défaut : `access_control` exige une session sur tout `/` sauf la page de connexion de démonstration et `/sante`.
- Un voter par type de ressource (`ProjetVoter`, `ArbitrageVoter`, `BuVoter`, `ImportVoter`), utilisé par les
  contrôleurs Twig, les Live Components et les opérations API Platform.
- Collections filtrées en requête (extension Doctrine API Platform et requêtes applicatives) : un CP ne charge jamais
  les lignes d'un autre projet.
- Les administrateurs n'ont pas accès aux données de pilotage : séparation des rôles (API-04 préparé). Exception, décision du PO du 02/01/2027 (US-065) : ils **lisent** tous les projets (liste, fiche, sous-écrans et API en lecture), sans jamais écrire ; leur accueil, la liste des alertes et le masquage des coûts (US-008) ne changent pas.

### Matrice des droits

| Ressource / action | CP | DP | Administrateur |
|--------------------|----|----|----------------|
| Lister, voir ses projets | ✅ | ✅ (tous) | ✅ (tous, lecture seule) |
| Saisir RAF, point hebdo, cotations | ✅ (ses projets) | ❌ | ❌ |
| Notes | ✅ (ses projets) | ✅ (écriture) | ❌ (lecture seule) |
| Demander un arbitrage | ✅ | ❌ | ❌ |
| Répondre à un arbitrage | ❌ | ✅ | ❌ |
| Chiffres BU, activité 4 semaines | ❌ | ✅ | ❌ |
| Coûts, marge à terminaison, montants de l'échéancier | masqué si coût individuel déductible | ✅ | masqué |
| Préparer le point CP / DP (IA) | ❌ | ✅ | ❌ |
| Accueil des projets, liste des alertes | ✅ | ✅ | ❌ (accueil d'administration à part) |
| Imports, correspondances, anomalies | ❌ | ❌ | ✅ |
| Modifier les seuils | ❌ | ✅ (lot 1, FR P2) | ❌ |

### Règle de masquage (NFR-012, D5)

Un agrégat de coût est masqué pour le CP lorsqu'il porte sur **moins de 3 personnes**, ou lorsque deux agrégats
visibles diffèrent d'une seule personne sur la même période. La règle vit dans `Acces\Domain\PolitiqueMasquage` et
s'applique dans les requêtes de lecture, avant la sérialisation : l'écran et l'API reçoivent la même valeur masquée.
Les seuils de la règle sont à valider avec la finance (D5).

## 4. Protection des données

| Sujet | Mesure |
|-------|--------|
| Données réelles | interdites dans le dépôt, en démonstration et à l'IA (SEC-08) ; contrôle CI des fichiers de données |
| Transit | TLS 1.3 (Caddy en local, Railway en démonstration), HSTS |
| Repos | chiffrement du disque fourni par Railway ; à exiger contractuellement en production (D3) |
| Secrets | variables d'environnement Railway ; `.env` versionné sans aucune valeur secrète |
| Journaux | JSON, sans nom, coût, jeton ni contenu de note ; journaux Railway hors UE → fictif seulement |
| Absences | aucun motif stocké (FR-017) |
| Fichiers importés | supprimés après application de l'import |

## 5. En-têtes HTTP

`Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; frame-ancestors 'none'`,
`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Strict-Transport-Security: max-age=31536000; includeSubDomains`,
`Referrer-Policy: strict-origin-when-cross-origin`, `Cross-Origin-Opener-Policy: same-origin`,
`Cross-Origin-Embedder-Policy: require-corp`, `Cross-Origin-Resource-Policy: same-origin`,
`Permissions-Policy: camera=(), microphone=(), geolocation=()`. ECharts est servi localement (AssetMapper), sans CDN.

## 6. Garde-fous IA (FR-030, NFR-016)

| Garde-fou | Mise en œuvre |
|-----------|---------------|
| IAG-01 aucun chiffre venant du modèle | le prompt ne contient pas de chiffres ; ceux de la synthèse sont insérés par l'application |
| IAG-02 suggestion distinguée | bloc « Proposition — à valider », non enregistrée tant que le CP ne la valide pas |
| IAG-04 pseudonymisation | noms de personnes et de clients remplacés par leur `code` avant envoi |
| IAG-05 journal et plafond | table `appel_ia` (profil, date, taille, durée, sans contenu), 20 appels/jour/profil |
| IAG-06 fonction coupable | variable `IA_ACTIVE=0` → bouton absent, opération API en `503` |
| IAG-08 point d'accès unique | un seul port `AssistantRedaction`, un seul adaptateur actif |

## 7. Conformité et écarts avant données réelles

| Écart | À traiter avant | Décision liée |
|-------|-----------------|---------------|
| Hébergeur sans engagement UE et journaux hors UE | toute donnée réelle | D3, ADR-005 |
| Fournisseur d'IA sans DPA au nom de Conserto | activation d'IA sur données réelles | D8 |
| Connexion d'entreprise et MFA | lot 1 | SEC-01 |
| Registre RGPD, durée de conservation des notes et points | lot 1 | — |
| Périmètre ISO 27001 de Conserto | production | CR-05 |

## 8. Checklist

```
✅ Authentification : session serveur, cookie HttpOnly/Secure/SameSite, expiration 30 min
✅ Autorisation : voters uniques, refus par défaut, tests écran + API
✅ Masquage des totaux : politique centralisée, tests de déduction
✅ Chiffrement : TLS 1.3 en transit ; au repos par l'hébergeur
✅ Validation des entrées : DTO validés, CSV validés, Twig échappé
✅ Limitation de débit : 300 req/min API, 5 imports/h, 20 synthèses IA/jour
⚠️ Hébergement de production et RGPD : à définir (D3) avant toute donnée réelle
⚠️ Fournisseur d'IA : à choisir (D8), fonction coupée par défaut
```
