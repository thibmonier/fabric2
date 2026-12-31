<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu;

use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Quantite;

/**
 * Un chiffre de la BU. Une classe par indicateur, repérée par la balise `app.indicateur_bu` (posée par `_instanceof` dans config/services.yaml : l'Application ne dépend pas de Symfony) ;
 * ajouter un indicateur = ajouter une classe, sans toucher au handler, au registre ni aux autres indicateurs (OCP).
 */
interface Indicateur
{
    /** Identifiant stable : segment d'URL du détail et clé de l'API. */
    public function code(): string;

    /** Rang d'affichage dans le bloc, du plus petit au plus grand. */
    public function ordre(): int;

    public function libelle(): string;

    /** « pct » (pourcentage) ou « eur » (euros). */
    public function unite(): string;

    public function formule(): string;

    /** Source d'import dont la fraîcheur s'affiche : temps, affectations, absences ou echeances. */
    public function source(): string;

    /** Vrai quand le chiffre révélerait le coût d'une personne : il passe par le masquage des coûts (US-008). */
    public function revelerCout(): bool;

    public function valeur(MoisChiffres $mois): ?Quantite;

    /** @return array{?Quantite, ?Quantite} minimum et maximum de la cible, nuls quand elle n'existe pas */
    public function cible(CiblesBu $cibles): array;

    /**
     * Termes du calcul affichés au détail d'un chiffre, tirés des mêmes données que sa valeur.
     *
     * @return list<Operande>
     */
    public function operandes(MoisChiffres $mois): array;

    /** Phrase du détail, sous le titre de l'écran. */
    public function description(): string;

    /** Ligne d'explication sous le badge de la tuile. */
    public function note(ContexteNote $contexte): string;

    /** @return ?array{string, string} titre et phrase du terme du calcul qui demande une explication */
    public function precision(): ?array;

    /** Phrase sous la valeur de la tuile quand l'indicateur en a une (US-044), nulle sans les données qu'elle exige. */
    public function sousLigne(MoisChiffres $mois): ?SousLigne;

    /** Vrai quand la tuile se lit en milliers d'euros (« 258 k€ »). */
    public function enKiloEuros(): bool;
}
