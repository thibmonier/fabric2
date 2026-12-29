<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Domain;

/**
 * Demande d'arbitrage d'un chef de projet au directeur : une question, au moins deux options, une échéance souhaitée.
 * Les invariants vivent ici (et dans les CHECK de la table) ; chaque transition rend une nouvelle valeur.
 * Une demande dont l'échéance passe reste ouverte : elle est seulement signalée en retard.
 */
final readonly class Arbitrage
{
    public const int CAUSE_MAX = 1000;
    public const int OPTION_MAX = 500;
    public const int REPONSE_MAX = 1000;

    /**
     * @param list<string> $options
     * @param ?int         $optionRetenue rang (à partir de 1) de l'option choisie par le directeur
     */
    public function __construct(
        public string $id,
        public string $projetId,
        public string $cause,
        public array $options,
        public \DateTimeImmutable $echeance,
        public StatutArbitrage $statut,
        public string $demandePar,
        public \DateTimeImmutable $demandeLe,
        public ?int $optionRetenue = null,
        public ?string $reponse = null,
        public ?string $reponduPar = null,
        public ?\DateTimeImmutable $reponduLe = null,
    ) {}

    /**
     * @param list<string> $options
     *
     * @throws ChampsInvalides un message par champ manquant (cause, options, echeance)
     */
    public static function demander(string $id, string $projetId, string $cause, array $options, ?\DateTimeImmutable $echeance, string $par, \DateTimeImmutable $le): self
    {
        $cause = trim($cause);
        $options = array_map(trim(...), $options);
        $erreurs = self::erreurs($cause, $options, $echeance);
        if ([] !== $erreurs || null === $echeance) {
            throw new ChampsInvalides($erreurs);
        }

        return new self($id, $projetId, $cause, $options, $echeance, StatutArbitrage::Ouverte, $par, $le);
    }

    /** @throws ChampsInvalides|ArbitrageDejaTranche */
    public function trancher(int $option, ?string $commentaire, string $par, \DateTimeImmutable $le): self
    {
        $this->exigerOuverte();
        $commentaire = trim($commentaire ?? '');
        if ($option < 1 || $option > \count($this->options)) {
            throw new ChampsInvalides(['option' => \sprintf('L\'option retenue est un nombre de 1 à %d.', \count($this->options))]);
        }
        if (mb_strlen($commentaire) > self::REPONSE_MAX) {
            throw new ChampsInvalides(['commentaire' => \sprintf('Le commentaire ne dépasse pas %d caractères.', self::REPONSE_MAX)]);
        }

        return new self($this->id, $this->projetId, $this->cause, $this->options, $this->echeance, StatutArbitrage::Tranchee, $this->demandePar, $this->demandeLe, $option, '' === $commentaire ? null : $commentaire, $par, $le);
    }

    /** @throws ArbitrageDejaTranche */
    public function retirer(): self
    {
        $this->exigerOuverte();

        return new self($this->id, $this->projetId, $this->cause, $this->options, $this->echeance, StatutArbitrage::Retiree, $this->demandePar, $this->demandeLe);
    }

    /** En retard : sans réponse et l'échéance (un jour calendaire) est strictement passée. */
    public function enRetard(\DateTimeImmutable $maintenant): bool
    {
        return StatutArbitrage::Ouverte === $this->statut && $this->echeance < $maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->setTime(0, 0);
    }

    public function optionRetenueTexte(): ?string
    {
        return null === $this->optionRetenue ? null : ($this->options[$this->optionRetenue - 1] ?? null);
    }

    /**
     * @param list<string> $options
     *
     * @return array<string, string>
     */
    private static function erreurs(string $cause, array $options, ?\DateTimeImmutable $echeance): array
    {
        $erreurs = [];
        if ('' === $cause) {
            $erreurs['cause'] = 'Il manque la question posée au directeur : la demande ne peut pas être envoyée.';
        } elseif (mb_strlen($cause) > self::CAUSE_MAX) {
            $erreurs['cause'] = \sprintf('La question ne dépasse pas %d caractères.', self::CAUSE_MAX);
        }
        $manquantes = array_keys(array_filter(array_slice(array_pad($options, 2, ''), 0, 2), static fn(string $o): bool => '' === $o));
        if ([] !== $manquantes || \count(array_filter($options, static fn(string $o): bool => '' !== $o)) < 2) {
            $erreurs['options'] = 'Il faut deux options : ' . ([] === $manquantes ? 'les options ne peuvent pas être vides.' : 'il manque l\'option ' . implode(' et l\'option ', array_map(static fn(int $i): string => ['A', 'B'][$i], $manquantes)) . '.');
        } elseif ([] !== array_filter($options, static fn(string $o): bool => mb_strlen($o) > self::OPTION_MAX)) {
            $erreurs['options'] = \sprintf('Une option ne dépasse pas %d caractères.', self::OPTION_MAX);
        }
        if (null === $echeance) {
            $erreurs['echeance'] = 'Il manque l\'échéance : la demande ne peut pas être envoyée.';
        }

        return $erreurs;
    }

    private function exigerOuverte(): void
    {
        StatutArbitrage::Ouverte === $this->statut || throw ArbitrageDejaTranche::pourId($this->id);
    }
}
