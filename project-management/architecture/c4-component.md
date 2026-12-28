# C4 niveau 3 — Composants de l'application

Référence : [tech-spec.md](../tech-spec.md) § 5.1. Chaque module suit Domain ← Application → Infrastructure / Presentation ;
Deptrac vérifie les frontières en CI.

```mermaid
C4Component
    title Composants — application web et worker
    Container_Boundary(app, "Application Symfony") {
        Component(ui, "Presentation Twig / Live Components", "Contrôleurs, composants", "Accueils, fiche projet, point hebdo, imports")
        Component(api, "Presentation API Platform", "Ressources /api/v1", "Mêmes cas d'usage que l'interface")
        Component(acces, "Acces", "Voters, PolitiqueMasquage, IdentityProvider", "Droits uniques, refus par défaut")
        Component(projet, "Projet", "Domaine + handlers", "Projet, lot, jalon, reste à faire")
        Component(suivi, "Suivi", "Domaine + handlers", "Point hebdo, cotation, note, arbitrage")
        Component(staffing, "Staffing", "Domaine + handlers", "Collaborateur, profil, affectation, temps, absence")
        Component(finance, "Finance", "Domaine + handlers", "Échéance, coût par profil")
        Component(integ, "Integration", "ImporterLot, SourceAdapter", "CSV, Float lecture seule, correspondance, anomalies")
        Component(stats, "Statistiques", "Formules §10, RecalculerFaits", "Faits quotidiens, chiffres BU")
        Component(alertes, "Alertes", "EvaluerRegles, StatutCalcule", "Seuils, classement, explication")
        Component(ia, "Ia", "AssistantRedaction", "Synthèse proposée (P1)")
    }
    ContainerDb(db, "PostgreSQL")

    Rel(ui, acces, "Vérifie les droits")
    Rel(api, acces, "Vérifie les droits")
    Rel(ui, projet, "Commandes / requêtes")
    Rel(api, projet, "Commandes / requêtes")
    Rel(ui, suivi, "Commandes / requêtes")
    Rel(api, integ, "Dépose un import")
    Rel(integ, staffing, "ImportTermine")
    Rel(integ, finance, "ImportTermine")
    Rel(projet, stats, "ResteAFaireSaisi")
    Rel(stats, alertes, "FaitsRecalcules")
    Rel(suivi, alertes, "PointHebdoEnregistre")
    Rel(suivi, ia, "Demande de synthèse")
    Rel(stats, db, "Faits quotidiens")
```

| Composant | Dépend de | N'a pas le droit de |
|-----------|-----------|---------------------|
| `*/Domain` | `Shared/Domain` | dépendre de Symfony, Doctrine, d'un autre module |
| `*/Application` | son Domain, ports, requêtes publiées des autres modules | accéder aux tables d'un autre module |
| `Presentation` (Twig et API) | handlers Application, Acces | contenir une règle métier ou un calcul |
| `Statistiques/Domain` (formules) | objets valeur `Jours`, `Montant` | être dupliquée ailleurs (NFR-020) |
