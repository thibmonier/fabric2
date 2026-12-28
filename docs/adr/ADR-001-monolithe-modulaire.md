# ADR-001 — Application unique découpée en modules

- **Statut** : Accepté
- **Date** : 2026-12-28
- **Références** : CDC §13 (ADR-01), NFR-022, [tech-spec](../../project-management/tech-spec.md) § 2 et § 5

## Contexte

Une seule personne développe le prototype, puis peut-être le lot 1. Le CDC demande de choisir entre une application
unique découpée en modules et plusieurs services. Les domaines (projet, suivi, staffing, finance, intégration,
statistiques) partagent fortement leurs données : un indicateur comme la marge à terminaison lit le projet, les temps,
les coûts par profil et le reste à faire. Les droits doivent être identiques partout (API-02).

## Décision

Une application Symfony unique, un seul dépôt, une seule image Docker, découpée en modules qui suivent les domaines du
CDC (`Projet`, `Suivi`, `Staffing`, `Finance`, `Integration`, `Statistiques`, `Alertes`, `Acces`, `Ia`, `Shared`).
Chaque module est hexagonal (Domain, Application, Infrastructure, Presentation). Les modules communiquent par requêtes
applicatives publiées et par événements de domaine sur Messenger ; ils ne lisent pas les tables les uns des autres.
Deptrac vérifie ces frontières en CI. Un processus worker (même image) traite les messages asynchrones.

## Alternatives

| Option | Raison du rejet |
|--------|-----------------|
| Plusieurs services (projet, intégration, statistiques) | coût d'exploitation et de déploiement disproportionné pour une personne ; transactions et droits répartis ; aucun besoin de mise à l'échelle séparée |
| Monolithe sans frontières de modules | extraction future impossible, couplage des formules aux écrans, contraire à NFR-020 |

## Conséquences

- ✅ Un déploiement, une base, des transactions simples ; transmission facile à une équipe.
- ✅ Un module pourra devenir un service plus tard (Integration est le candidat naturel) grâce aux frontières vérifiées.
- ⚠️ La discipline des frontières repose sur Deptrac et la revue : une dépendance interdite fait échouer la CI.
- ⚠️ Un pic de traitement (import volumineux) partage la base avec l'interface ; atténué par le worker séparé et les
  traitements par paquets.
