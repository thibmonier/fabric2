<?php

declare(strict_types=1);

// Story: US-009, US-016, US-054

namespace App\Projet\Domain;

use App\Shared\Domain\PerimetreProjets;

interface AlerteRepository
{
    /** @return list<Alerte> */
    public function ouvertesDuProjet(string $projetId): array;

    public function identifiantSuivant(): string;

    public function ouvrir(Alerte $alerte): void;

    /** Met à jour une alerte déjà ouverte (niveau, valeur, seuil, explication) sans la rouvrir : sa date d'ouverture est conservée. */
    public function actualiser(string $id, NiveauAlerte $niveau, ?string $valeur, ?string $seuil, ?string $detail): void;

    public function clore(string $id, \DateTimeImmutable $le): void;

    /** Un seul accusé par alerte : le premier est conservé (sans effet si l'alerte est déjà accusée). */
    public function accuser(string $id, string $par, \DateTimeImmutable $le): void;

    /** Remplace tout report précédent, levé ou non. */
    public function reporter(string $id, ReportAlerte $report): void;

    /** Levée à la demande : le report disparaît, sans trace. */
    public function leverReport(string $id): void;

    /** Levée par une aggravation : la date et le niveau du report sont gardés pour la mention « Aggravée depuis le report ». */
    public function leverReportParAggravation(string $id, \DateTimeImmutable $le): void;

    /**
     * Alertes ouvertes des projets du périmètre (appliqué dans la requête), les plus graves d'abord, les non accusées avant les accusées, puis les plus anciennes.
     * Les alertes à report actif sont exclues sauf si le filtre les inclut.
     *
     * @return list<AlerteVue>
     */
    public function ouvertes(PerimetreProjets $perimetre, FiltreAlertes $filtre, \DateTimeImmutable $maintenant, int $limite, int $decalage): array;

    /**
     * Alertes ouvertes dont le report court encore (onglet « Reportées »), celles qui reviennent le plus tôt d'abord.
     *
     * @return list<AlerteVue>
     */
    public function reportees(PerimetreProjets $perimetre, \DateTimeImmutable $maintenant): array;

    public function compterOuvertes(PerimetreProjets $perimetre, FiltreAlertes $filtre, \DateTimeImmutable $maintenant): int;

    /** @return list<AlerteVue> les plus récemment closes d'abord */
    public function closes(PerimetreProjets $perimetre, int $limite): array;

    /** Sans filtre de périmètre : le droit PROJET_VOIR est vérifié par le voter sur le résultat. */
    public function trouver(string $id): ?AlerteVue;
}
