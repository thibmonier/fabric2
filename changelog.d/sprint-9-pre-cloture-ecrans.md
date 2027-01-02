### Ajouté

- US-059 : le tableau « Projets critiques » de l'accueil du directeur (marge vendue, à terminaison et marge perdue par projet, total) et la tuile « Dont projets critiques » de Finance, avec la même règle de marge perdue restreinte aux projets de santé critique.

### Modifié

- US-059 : coûts masqués, la tuile « Marge perdue » de l'accueil du directeur reste à sa place avec la mention « Masquée », sans montant, comme sur Finance.
- US-059 : la colonne « Statut » de la liste Finance devient « Marge » avec des états propres à la marge (« Conforme », « Sous la marge vendue », « Très sous la marge vendue ») ; « Critique » reste réservé à la santé du projet.
- US-069 : le jeu fictif aligne les affectations passées sur les temps saisis ; l'écran des écarts ne montre plus que cinq planifiés sans temps et trois temps sans affectation volontaires.
- US-066 : un seul message « Filtre ignoré » (titre, cause, lien « Réinitialiser les filtres ») pour les dashboards et les écarts entre sources.
- US-063 : à moins de 600 px, les étiquettes du graphique de confrontation par profil sont abrégées (« non saisi », « −12 j ») et ne se chevauchent plus.
- US-030 : un bandeau d'information ou d'attention présent au chargement n'est plus annoncé aux lecteurs d'écran (`role="status"` réservé aux confirmations et aux messages qui apparaissent).

### Corrigé

- US-067 : « affectation déjà connue » s'accorde au singulier dans le message de rejeu.
- US-069 : « plus qu'Everwin ne montre » (élision).
- README : la migration automatique locale n'a lieu qu'au démarrage du conteneur web ; relancer `docker compose up -d web` après une mise à jour du code.
