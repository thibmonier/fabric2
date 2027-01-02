<?php

declare(strict_types=1);

// Story: US-063

namespace App\Projet\Presentation\Web;

/**
 * Une ligne du tableau « Confrontation par profil », prête à afficher : jours sans unité (« 62 », comme le filtre `jours`), écart signé (« −12 », « +4 », « 0 »),
 * statut en texte (jamais la couleur seule). `reste`, `ecart` et `manque` sont absents tant que le reste à faire n'est pas saisi : jamais un zéro.
 */
final readonly class LigneAffichee
{
    public const string COUVERT = 'couvert';
    public const string NON_COUVERT = 'non_couvert';
    public const string NON_SAISI = 'non_saisi';

    public function __construct(
        public ?string $code,
        public string $libelle,
        public ?string $reste,
        public string $ferme,
        public string $provisoire,
        public string $prevu,
        public ?string $ecart,
        /** L'écart de l'API (reste à faire moins prévu, positif : jours non couverts), pour la parité écran et API. */
        public ?string $ecartApi,
        public string $statut,
        public string $statutTexte,
        public string $detail,
        public ?string $finResultante,
    ) {}
}
