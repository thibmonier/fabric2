# ADR-007 — Front Symfony UX : Turbo, Twig Components, CSS par composant sans inline

- **Statut** : Accepté
- **Date** : 2026-12-28
- **Références** : US-027 à US-030, FR-023, ADR-002, `design/theme.css`

## Contexte

Le sprint 3 aligne les écrans sur les maquettes (`design/maquettes/`). Les maquettes sont des pages HTML à styles
inline (`style=`) et chargent Plus Jakarta Sans depuis Google Fonts. L'application impose une CSP
`default-src 'self'; script-src 'self' 'nonce-…'; style-src 'self'` (sans nonce pour les styles) : ni `style=`, ni
balise `<style>` injectée, ni police externe. Le front est rendu par le serveur (ADR-002) et servi par AssetMapper, sans
chaîne Node.

## Décision

- **Navigation** : Turbo Drive (`symfony/ux-turbo`) sur toutes les pages, pour changer d'écran sans rechargement complet.
  Turbo Frames pour les zones qui se rafraîchissent seules. `data-turbo="false"` sur les formulaires qui doivent
  recharger la page entière : bascule de thème (`data-theme` de `<html>`), connexion et déconnexion (session).
- **Composants d'affichage** : Twig Components **anonymes** (`templates/components/` : `Carte`, `CarteKpi`, `Badge`,
  `Tableau`, `ColonneTri`, `Bandeau`, `TitrePage`), sans classe PHP. Une classe PHP `#[AsTwigComponent]` n'existe que si
  le composant porte de la logique (ex. `Coque:Menu`, entrées filtrées par `is_granted`). `symfony/ux-twig-component` est
  déclaré explicitement dans `composer.json`.
- **Interactif** : Live Components pour ce qui change côté serveur sans rechargement (saisie du reste à faire).
- **CSS** : un fichier par composant dans `assets/styles/`, importé par `app.css` (`@import`, réécrit par AssetMapper),
  uniquement sur les jetons de `theme.css`, aucune couleur en dur. Les styles inline des maquettes deviennent des
  classes. La CI échoue si `style=` apparaît dans `templates/` (`composer styles-inline`).
- **Barre de progression Turbo** : Turbo injecte une balise `<style>` que la CSP bloque. `assets/app.js` empêche cette
  insertion pendant le chargement de Turbo ; `styles/turbo.css` habille `.turbo-progress-bar` avec nos jetons.
- **Police** : Plus Jakarta Sans auto-hébergée (woff2 variable, sous-ensemble latin, licence OFL), `font-display: swap`.
- **Hors périmètre** : les graphiques (ECharts, US-022) ne sont pas traités ici.

## Alternatives

| Option | Raison du rejet |
|--------|-----------------|
| Ajouter un nonce à `style-src` | affaiblit la CSP et demande un nonce sur chaque style ; les classes CSS suffisent |
| `style-src 'unsafe-inline'` | supprime la protection contre l'injection de styles |
| Google Fonts | contraire à `default-src 'self'` et dépendance à un tiers |
| Turbo sans Symfony UX | `symfony/ux-turbo` apporte l'intégration Twig, Stimulus et CSRF par en-tête déjà prévue |
| Une classe PHP par composant | du code sans logique ; les composants anonymes suffisent |

## Conséquences

- ✅ Rendu des maquettes sans dépendance externe et CSP inchangée.
- ✅ Les composants sont réutilisés par chaque écran, avec un seul endroit où modifier le rendu.
- ⚠️ Le contournement de la barre de progression dépend du fonctionnement interne de Turbo (balise `<style>` insérée
  dans `<head>`) : à revérifier à chaque montée de version majeure de Turbo.
- ⚠️ Les attributs de présentation SVG (`fill`, `stroke`, `width`) restent autorisés ; seul `style=` est interdit.
- ⚠️ La police est une unique police variable : les graisses 400 à 700 ; une autre graisse demande un nouveau fichier.
