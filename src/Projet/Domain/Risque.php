<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Domain;

/**
 * Risque majeur d'un projet : un libellé, une gravité, une action, son responsable et son échéance. Au plus trois risques ouverts par projet
 * (le plafond est tenu par le cas d'usage sous verrou du projet et le dernier garde-fou reste la base) ; un risque clos ne compte plus.
 * Se distingue des notes-actions (US-014) : c'est un objet suivi, qui se modifie et se clôt.
 */
final readonly class Risque
{
    public const int PLAFOND_OUVERTS = 3;
    public const string MESSAGE_PLAFOND = 'Trois risques majeurs au plus : clos ou modifie l\'un d\'eux';
    private const int LIBELLE_MAX = 200;
    private const int ACTION_MAX = 500;
    private const int RESPONSABLE_MAX = 100;

    public function __construct(
        public string $id,
        public string $projetId,
        public string $libelle,
        public GraviteRisque $gravite,
        public string $action,
        public string $responsable,
        public \DateTimeImmutable $echeance,
        public StatutRisque $statut,
        public string $creePar,
        public \DateTimeImmutable $creeLe,
        public ?\DateTimeImmutable $closLe = null,
    ) {}

    /** @throws ChampsInvalides un message par champ fautif (libelle, gravite, action, responsable, echeance) */
    public static function declarer(string $id, string $projetId, string $libelle, string $gravite, string $action, string $responsable, string $echeance, string $par, \DateTimeImmutable $le): self
    {
        [$libelle, $graviteValide, $action, $responsable, $date] = self::valider($libelle, $gravite, $action, $responsable, $echeance);

        return new self($id, $projetId, $libelle, $graviteValide, $action, $responsable, $date, StatutRisque::Ouvert, $par, $le);
    }

    /** @throws ChampsInvalides */
    public function modifier(string $libelle, string $gravite, string $action, string $responsable, string $echeance): self
    {
        if (StatutRisque::Clos === $this->statut) {
            throw new ChampsInvalides(['risque' => 'Un risque clos ne se modifie plus.']);
        }
        [$libelle, $graviteValide, $action, $responsable, $date] = self::valider($libelle, $gravite, $action, $responsable, $echeance);

        return new self($this->id, $this->projetId, $libelle, $graviteValide, $action, $responsable, $date, $this->statut, $this->creePar, $this->creeLe);
    }

    /** Idempotent : un risque déjà clos garde sa date de clôture. */
    public function clore(\DateTimeImmutable $le): self
    {
        if (StatutRisque::Clos === $this->statut) {
            return $this;
        }

        return new self($this->id, $this->projetId, $this->libelle, $this->gravite, $this->action, $this->responsable, $this->echeance, StatutRisque::Clos, $this->creePar, $this->creeLe, $le);
    }

    public function estOuvert(): bool
    {
        return StatutRisque::Ouvert === $this->statut;
    }

    /** Échue le lendemain de l'échéance ; un risque clos n'est jamais échu. Comparaison par jour civil, sans heure. */
    public function actionEchue(\DateTimeImmutable $jour): bool
    {
        return $this->estOuvert() && $this->echeance->format('Y-m-d') < $jour->format('Y-m-d');
    }

    /** @return array{string, GraviteRisque, string, string, \DateTimeImmutable} */
    private static function valider(string $libelle, string $gravite, string $action, string $responsable, string $echeance): array
    {
        [$libelle, $action, $responsable] = [trim($libelle), trim($action), trim($responsable)];
        $graviteValide = GraviteRisque::tryFrom(trim($gravite));
        $date = DateSaisie::depuis($echeance);
        $erreurs = array_filter([
            'libelle' => self::erreurTexte($libelle, self::LIBELLE_MAX, 'Saisissez le libellé du risque.'),
            'gravite' => null === $graviteValide ? 'Choisissez faible, moyenne ou élevée.' : null,
            'action' => self::erreurTexte($action, self::ACTION_MAX, 'Saisissez l\'action à mener.'),
            'responsable' => self::erreurTexte($responsable, self::RESPONSABLE_MAX, 'Saisissez le responsable de l\'action.'),
            'echeance' => null === $date ? 'Date attendue au format jj/mm/aaaa.' : null,
        ]);
        if ([] !== $erreurs || null === $graviteValide || null === $date) {
            throw new ChampsInvalides($erreurs);
        }

        return [$libelle, $graviteValide, $action, $responsable, $date];
    }

    private static function erreurTexte(string $texte, int $max, string $manquant): ?string
    {
        return match (true) {
            '' === $texte => $manquant,
            mb_strlen($texte) > $max => \sprintf('%d caractères au plus.', $max),
            default => null,
        };
    }
}
