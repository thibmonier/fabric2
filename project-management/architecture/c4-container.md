# C4 niveau 2 — Conteneurs

Référence : [tech-spec.md](../tech-spec.md) § 2.2 et § 5.3, [ADR-001](../../docs/adr/ADR-001-monolithe-modulaire.md), [ADR-005](../../docs/adr/ADR-005-hebergement.md).

```mermaid
C4Container
    title Conteneurs — prototype (démonstration Railway)
    Person(user, "Utilisateur", "CP, DP, administrateur")

    Container_Boundary(rw, "Railway — environnement demo, données fictives") {
        Container(web, "Application web", "FrankenPHP 1.14 / PHP 8.6 / Symfony 8.2", "Interface Twig + Live Components et API Platform /api/v1")
        Container(worker, "Worker", "Même image Docker, messenger:consume", "Imports, recalcul des faits quotidiens, évaluation des alertes, Scheduler")
        ContainerDb(db, "PostgreSQL", "PostgreSQL 17", "Données métier, faits quotidiens, file Messenger, cache, limiteur de débit")
    }

    System_Ext(float, "Float API", "Lecture seule")
    System_Ext(ia, "Fournisseur d'IA", "Désactivable")

    Rel(user, web, "Pages et API", "HTTPS")
    Rel(web, db, "Lecture/écriture", "SQL")
    Rel(web, db, "Publie des messages", "transport Doctrine")
    Rel(worker, db, "Consomme les messages", "LISTEN/NOTIFY")
    Rel(worker, float, "GET", "HTTPS")
    Rel(web, ia, "Synthèse à la demande", "HTTPS")
```

| Conteneur | Image | Processus | Mise à l'échelle |
|-----------|-------|-----------|------------------|
| web | `fabric2:<commit>` | `frankenphp run` | 1 instance (démonstration) |
| worker | `fabric2:<commit>` | `bin/console messenger:consume async scheduler_default --time-limit=3600` | 1 instance ; messages idempotents, duplicable |
| db | PostgreSQL géré Railway | — | sauvegarde quotidienne Railway |

En local, `compose.yaml` reproduit les trois conteneurs (`php`, `worker`, `database`).
