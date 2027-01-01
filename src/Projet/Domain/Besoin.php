<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Domain;

/**
 * Besoin de staffing déclaré par un chef de projet : un profil, des jours par semaine (0,5 à 5 par pas de 0,5), une période, une certitude.
 * Les invariants vivent ici et dans les CHECK de la table `besoin`. Un besoin ne se modifie pas : on le supprime et on le déclare à nouveau.
 */
final readonly class Besoin
{
    /** Bornes de la période (audit sécurité S7 n° 2) : sans elles, un besoin « jusqu'en 9999 » fausserait les écrans de staffing. */
    public const string DUREE_MAX = '+2 years';
    public const string HORIZON_MAX = '+3 years';
    /** Plafond de repli si la règle `besoins_par_projet` a disparu de la table `seuil`. */
    public const int PLAFOND_PAR_DEFAUT = 20;
    public const string MESSAGE_JOURS = 'Saisissez un nombre de jours par semaine, de 0,5 à 5.';

    public function __construct(
        public string $id,
        public string $projetId,
        public string $profil,
        public string $joursParSemaine,
        public \DateTimeImmutable $du,
        public \DateTimeImmutable $au,
        public CertitudeBesoin $certitude,
        public string $declarePar,
        public \DateTimeImmutable $declareLe,
    ) {}

    /**
     * @param list<string> $profilsConnus liste fermée des profils ; vide : aucun profil n'est accepté
     *
     * @throws ChampsInvalides un message par champ fautif (profil, jours, du, au, certitude)
     */
    public static function declarer(string $id, string $projetId, string $profil, string $jours, string $du, string $au, string $certitude, string $par, \DateTimeImmutable $le, array $profilsConnus): self
    {
        $profil = trim($profil);
        $normalises = self::jours($jours);
        $debut = DateSaisie::depuis($du);
        $fin = DateSaisie::depuis($au);
        $certitudeValide = CertitudeBesoin::tryFrom(trim($certitude));
        $erreurs = array_filter([
            'profil' => !\in_array($profil, $profilsConnus, true) ? 'Choisissez un profil dans la liste.' : null,
            'jours' => null === $normalises ? self::MESSAGE_JOURS : null,
            'du' => null === $debut ? 'Date attendue au format jj/mm/aaaa.' : null,
            'au' => self::erreurFin($debut, $fin, $le),
            'certitude' => null === $certitudeValide ? 'Choisissez ferme ou probable.' : null,
        ]);
        if ([] !== $erreurs || null === $normalises || null === $debut || null === $fin || null === $certitudeValide) {
            throw new ChampsInvalides($erreurs);
        }

        return new self($id, $projetId, $profil, $normalises, $debut, $fin, $certitudeValide, $par, $le);
    }

    /** Le nombre de jours en texte à un chiffre après la virgule (« 2,5 » ou « 2.5 » donnent « 2.5 »), ou null hors des bornes et du pas. */
    private static function jours(string $saisie): ?string
    {
        $texte = str_replace(',', '.', trim($saisie));
        if (1 !== preg_match('/^\d+(\.\d+)?$/', $texte)) {
            return null;
        }
        $demis = (float) $texte * 2;

        return $demis >= 1 && $demis <= 10 && $demis === floor($demis) ? number_format($demis / 2, 1, '.', '') : null;
    }

    private static function erreurFin(?\DateTimeImmutable $debut, ?\DateTimeImmutable $fin, \DateTimeImmutable $aujourdhui): ?string
    {
        if (null === $fin) {
            return 'Date attendue au format jj/mm/aaaa.';
        }
        if (null !== $debut && $fin < $debut) {
            return 'La date de fin doit être le jour du début ou après.';
        }
        if (null !== $debut && $fin > $debut->modify(self::DUREE_MAX)) {
            return 'La période d\'un besoin ne peut pas dépasser 2 ans.';
        }

        return $fin->format('Y-m-d') > $aujourdhui->modify(self::HORIZON_MAX)->format('Y-m-d') ? 'La date de fin ne peut pas dépasser 3 ans à partir d\'aujourd\'hui.' : null;
    }
}
