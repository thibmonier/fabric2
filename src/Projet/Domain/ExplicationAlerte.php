<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Domain;

/**
 * Ce qu'une alerte dit à son lecteur : la règle, la valeur constatée, le seuil franchi et l'action qui la résout.
 * `action` est un code (reste_a_faire, echeancier, projet, point_hebdo) : la présentation en fait un lien, le Domain ne connaît pas les routes.
 */
final readonly class ExplicationAlerte
{
    private function __construct(
        public string $regle,
        public string $description,
        public string $valeur,
        public string $seuil,
        public string $action,
        public string $actionLibelle,
        public string $effet,
        public ?string $phrase = null,
        public string $causeDeCloture = 'Cause disparue',
    ) {}

    public static function depuis(AlerteVue $alerte): self
    {
        $valeur = $alerte->valeur ?? '0.00';
        $seuil = $alerte->seuil ?? '0.00';
        $niveau = NiveauAlerte::Rouge === $alerte->niveau ? 'Critique' : 'À surveiller';
        $effet = NiveauAlerte::Rouge === $alerte->niveau
            ? 'Le projet est rouge tant que l\'alerte est ouverte : un statut vert saisi avec justification ne la masque pas.'
            : 'Le projet est à surveiller tant que l\'alerte est ouverte.';

        [$regle, $description, $valeurTexte, $seuilTexte, $action, $libelle] = match ($alerte->regle) {
            RegleDeriveBudget::CODE => [
                'Dérive du budget',
                'Atterrissage moins budget révisé, rapporté au budget révisé.',
                '+' . self::nombre($valeur) . ' %',
                \sprintf('%s à %s %%', $niveau, self::entier($seuil)),
                NiveauAlerte::Rouge === $alerte->niveau ? 'reste_a_faire' : 'projet',
                NiveauAlerte::Rouge === $alerte->niveau ? 'Revoir le reste à faire' : 'Voir le projet',
            ],
            RegleConsommeSuperieurBudget::CODE => [
                'Consommé au-delà du budget',
                'Le consommé dépasse le budget révisé du projet.',
                self::nombre($valeur) . ' j',
                'Budget révisé : ' . self::nombre($seuil) . ' j',
                'reste_a_faire',
                'Revoir le reste à faire',
            ],
            RegleEcheanceNonFacturee::CODE => [
                'Échéance non facturée',
                'Une échéance de facturation est dépassée sans être facturée.',
                self::entier($valeur) . ' jours de retard',
                \sprintf('%s à %s jours de retard', $niveau, self::entier($seuil)),
                'echeancier',
                'Voir l\'échéancier',
            ],
            RegleSansPointHebdo::CODE => [
                'Point hebdomadaire manquant',
                'Aucun point hebdomadaire n\'est enregistré pour la semaine en cours.',
                self::entier($valeur) . ' jours après le lundi',
                \sprintf('%s à %s jours après le lundi', $niveau, self::entier($seuil)),
                'point_hebdo',
                'Remplir le point hebdomadaire',
            ],
            RegleResteAFaireAncien::CODE => [
                'Reste à faire non actualisé',
                'Le reste à faire n\'a pas été saisi depuis plusieurs jours.',
                self::entier($valeur) . ' jours sans saisie',
                \sprintf('%s à %s jours', $niveau, self::entier($seuil)),
                'reste_a_faire',
                'Actualiser le reste à faire',
            ],
            default => [$alerte->regle, 'Règle d\'alerte du projet.', self::nombre($valeur), self::nombre($seuil), 'projet', 'Voir le projet'],
        };

        return new self($regle, $description, $valeurTexte, $seuilTexte, $action, $libelle, $effet, null === $alerte->detail ? null : self::lisible($alerte->detail), self::cause($alerte->regle));
    }

    /** « 12.50 » → « 12,50 » (écran français). */
    private static function nombre(string $decimal): string
    {
        return str_replace('.', ',', $decimal);
    }

    /** « 10.00 » → « 10 » : un seuil rond se lit sans décimales. */
    private static function entier(string $decimal): string
    {
        return str_ends_with($decimal, '.00') ? substr($decimal, 0, -3) : self::nombre($decimal);
    }

    /** La phrase du moteur à l'écran : virgule française et nombres ronds sans « ,00 » (« 360.00 j » → « 360 j », « 14 400,00 € » → « 14 400 € »). */
    private static function lisible(string $detail): string
    {
        $virgule = preg_replace('/(\d)\.(\d{2})(?!\d)/', '$1,$2', $detail) ?? $detail;

        return preg_replace('/(\d),00(?!\d)/', '$1', $virgule) ?? $virgule;
    }

    /** Une alerte se ferme seule quand sa cause disparaît : la cause de la clôture se lit dans la règle. */
    private static function cause(string $regle): string
    {
        return match ($regle) {
            RegleDeriveBudget::CODE => 'Dérive repassée sous le seuil',
            RegleConsommeSuperieurBudget::CODE => 'Consommé repassé sous le budget',
            RegleEcheanceNonFacturee::CODE => 'Échéance facturée',
            RegleSansPointHebdo::CODE => 'Point hebdomadaire saisi',
            RegleResteAFaireAncien::CODE => 'Reste à faire mis à jour',
            default => 'Cause disparue',
        };
    }
}
