# C4 niveau 1 — Contexte système

Prototype (lot 0), données fictives uniquement. Référence : [tech-spec.md](../tech-spec.md) § 2.

```mermaid
C4Context
    title Contexte — Pilotage de La Fabrique (prototype)
    Person(cp, "Chef de projet (P-001)", "Suit ses projets, saisit le reste à faire, remplit le point hebdo, demande un arbitrage")
    Person(dp, "Directeur de La Fabrique (P-002)", "Lit les décisions à prendre, répond aux arbitrages, suit la BU")
    Person(fin, "Finance (P-003)", "Valide les formules (lecture, lot 1)")
    Person(admin, "Administrateur (P-004)", "Dépose les imports, traite les anomalies et les correspondances")

    System(app, "Pilotage de La Fabrique", "Application web et API REST")

    System_Ext(csv, "Exports au format commun (CSV)", "Temps, échéances, coûts par profil, affectations, absences — fictifs")
    System_Ext(float, "Float", "Staffing, API en lecture seule (P1, PT-03)")
    System_Ext(ia, "Fournisseur d'IA", "Proposition de synthèse (P1, PT-07, D8 non tranché)")
    System_Ext(everwin, "Everwin SX", "Source des exports temps et finances (lot 1, pas d'API publique)")

    Rel(cp, app, "Utilise", "HTTPS")
    Rel(dp, app, "Utilise", "HTTPS")
    Rel(fin, app, "Consulte", "HTTPS")
    Rel(admin, app, "Dépose des fichiers", "HTTPS")
    Rel(everwin, csv, "Export manuel")
    Rel(app, csv, "Lit et contrôle")
    Rel(app, float, "GET uniquement", "HTTPS, jeton Bearer")
    Rel(app, ia, "Texte pseudonymisé", "HTTPS")
```

| Élément | Remarque |
|---------|----------|
| Frontière de confiance | Tout ce qui entre (CSV, Float) est validé par le module Integration avant écriture |
| Données sortantes | Seul le fournisseur d'IA reçoit du texte, pseudonymisé, fonction coupable |
| Hors prototype | Everwin direct, GitLab, SharePoint, Salesforce, données RH |
