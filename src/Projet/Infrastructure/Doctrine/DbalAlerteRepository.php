<?php

declare(strict_types=1);

// Story: US-009, US-016, US-054

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\AccuseAlerte;
use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\FiltreAlertes;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ReportAlerte;
use App\Shared\Domain\PerimetreProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

#[AsAlias(AlerteRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'alerte'])]
final readonly class DbalAlerteRepository implements AlerteRepository
{
    private const string FORMAT_DATE = 'Y-m-d H:i:sP';
    /** Report en cours (ADR-013), même règle que `ReportAlerte::etatA` (parité vérifiée par DbalAlerteReportPariteTest) : ni levé, ni arrivé à sa date, ni dépassé par une aggravation (orange reportée passée au rouge). */
    private const string REPORT_ACTIF = "a.reportee_jusqu_au IS NOT NULL AND a.report_leve_le IS NULL AND a.reportee_jusqu_au > :jour AND (a.niveau = 'orange' OR a.niveau_au_report = 'rouge')";

    public function __construct(private Connection $connexion, private PerimetreExtension $perimetre) {}

    public function ouvertesDuProjet(string $projetId): array
    {
        if (!Uuid::isValid($projetId)) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative(
            'SELECT id, projet_id, echeance_id, regle, niveau, ouverte_le, valeur, seuil, unite, detail, accusee_par, accusee_le, reportee_jusqu_au, niveau_au_report, report_leve_le FROM alerte WHERE projet_id = :projet AND close_le IS NULL ORDER BY ouverte_le, id',
            ['projet' => $projetId],
        );

        return array_map(static fn(array $l): Alerte => new Alerte(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texteOuNul($l['echeance_id']),
            self::texte($l['regle']),
            NiveauAlerte::from(self::texte($l['niveau'])),
            new \DateTimeImmutable(self::texte($l['ouverte_le'])),
            self::texteOuNul($l['valeur']),
            self::texteOuNul($l['seuil']),
            self::texteOuNul($l['unite']),
            self::texteOuNul($l['detail']),
            self::accuse($l),
            self::report($l),
        ), $lignes);
    }

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function ouvrir(Alerte $alerte): void
    {
        $this->connexion->insert('alerte', [
            'id' => $alerte->id,
            'projet_id' => $alerte->projetId,
            'echeance_id' => $alerte->echeanceId,
            'regle' => $alerte->regle,
            'niveau' => $alerte->niveau->value,
            'ouverte_le' => $alerte->ouverteLe->format(self::FORMAT_DATE),
            'valeur' => $alerte->valeur,
            'seuil' => $alerte->seuil,
            'unite' => $alerte->unite,
            'detail' => $alerte->detail,
        ]);
    }

    public function actualiser(string $id, NiveauAlerte $niveau, ?string $valeur, ?string $seuil, ?string $detail): void
    {
        $this->connexion->update('alerte', ['niveau' => $niveau->value, 'valeur' => $valeur, 'seuil' => $seuil, 'detail' => $detail], ['id' => $id]);
    }

    public function accuser(string $id, string $par, \DateTimeImmutable $le): void
    {
        $this->connexion->executeStatement('UPDATE alerte SET accusee_par = :par, accusee_le = :le WHERE id = :id AND accusee_par IS NULL', ['par' => $par, 'le' => $le->format(self::FORMAT_DATE), 'id' => $id]);
    }

    public function reporter(string $id, ReportAlerte $report): void
    {
        $this->connexion->update('alerte', ['reportee_jusqu_au' => $report->jusquAu->format('Y-m-d'), 'niveau_au_report' => $report->niveauAuReport->value, 'report_leve_le' => null], ['id' => $id]);
    }

    public function leverReport(string $id): void
    {
        $this->connexion->update('alerte', ['reportee_jusqu_au' => null, 'niveau_au_report' => null, 'report_leve_le' => null], ['id' => $id]);
    }

    public function leverReportParAggravation(string $id, \DateTimeImmutable $le): void
    {
        $this->connexion->update('alerte', ['report_leve_le' => $le->format(self::FORMAT_DATE)], ['id' => $id]);
    }

    public function clore(string $id, \DateTimeImmutable $le): void
    {
        $this->connexion->update('alerte', ['close_le' => $le->format(self::FORMAT_DATE)], ['id' => $id]);
    }

    public function ouvertes(PerimetreProjets $perimetre, FiltreAlertes $filtre, \DateTimeImmutable $maintenant, int $limite, int $decalage): array
    {
        $requete = $this->vues($perimetre, $filtre, $maintenant)->andWhere('a.close_le IS NULL')
            // Rouge d'abord, puis la plus ancienne ; l'identifiant départage les ex æquo pour un ordre stable.
            ->orderBy("CASE a.niveau WHEN 'rouge' THEN 0 ELSE 1 END", 'ASC')->addOrderBy('CASE WHEN a.accusee_le IS NULL THEN 0 ELSE 1 END', 'ASC')->addOrderBy('a.ouverte_le', 'ASC')->addOrderBy('a.id', 'ASC')
            ->setMaxResults($limite)->setFirstResult($decalage);

        return array_map($this->vue(...), $requete->executeQuery()->fetchAllAssociative());
    }

    public function reportees(PerimetreProjets $perimetre, \DateTimeImmutable $maintenant): array
    {
        $requete = $this->base();
        $this->perimetre->appliquer($requete, $perimetre, 'p');
        $requete->andWhere('a.close_le IS NULL')->andWhere(self::REPORT_ACTIF)->setParameter('jour', self::jour($maintenant))
            ->orderBy('a.reportee_jusqu_au', 'ASC')->addOrderBy('a.id', 'ASC');

        return array_map($this->vue(...), $requete->executeQuery()->fetchAllAssociative());
    }

    public function compterOuvertes(PerimetreProjets $perimetre, FiltreAlertes $filtre, \DateTimeImmutable $maintenant): int
    {
        $requete = $this->vues($perimetre, $filtre, $maintenant)->select('COUNT(*)')->andWhere('a.close_le IS NULL');
        $nombre = $requete->executeQuery()->fetchOne();

        return \is_numeric($nombre) ? (int) $nombre : 0;
    }

    public function closes(PerimetreProjets $perimetre, int $limite): array
    {
        $requete = $this->vues($perimetre, new FiltreAlertes(avecReportees: true), new \DateTimeImmutable())->andWhere('a.close_le IS NOT NULL')
            ->orderBy('a.close_le', 'DESC')->addOrderBy('a.id', 'ASC')->setMaxResults($limite);

        return array_map($this->vue(...), $requete->executeQuery()->fetchAllAssociative());
    }

    public function trouver(string $id): ?AlerteVue
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $ligne = $this->base()->andWhere('a.id = :id')->setParameter('id', $id)->executeQuery()->fetchAssociative();

        return false === $ligne ? null : $this->vue($ligne);
    }

    private function base(): QueryBuilder
    {
        return $this->connexion->createQueryBuilder()
            ->select('a.id', 'a.projet_id', 'p.nom AS projet_nom', 'c.nom AS client', 'p.chef_projet_code', 'a.regle', 'a.niveau', 'a.valeur', 'a.seuil', 'a.unite', 'a.detail', 'a.ouverte_le', 'a.close_le', 'a.accusee_par', 'a.accusee_le', 'a.reportee_jusqu_au', 'a.niveau_au_report', 'a.report_leve_le')
            ->from('alerte', 'a')
            ->innerJoin('a', 'projet', 'p', 'p.id = a.projet_id')
            ->innerJoin('p', 'client', 'c', 'c.id = p.client_id');
    }

    /** Une seule requête : périmètre et filtres sont dans le SQL, jamais appliqués après coup. */
    private function vues(PerimetreProjets $perimetre, FiltreAlertes $filtre, \DateTimeImmutable $maintenant): QueryBuilder
    {
        $requete = $this->base();
        $this->perimetre->appliquer($requete, $perimetre, 'p');
        if (!$filtre->avecReportees) {
            $requete->andWhere('NOT COALESCE((' . self::REPORT_ACTIF . '), FALSE)')->setParameter('jour', self::jour($maintenant));
        }
        if (null !== $filtre->niveau) {
            $requete->andWhere('a.niveau = :niveau')->setParameter('niveau', $filtre->niveau->value);
        }
        if (null !== $filtre->projetId && Uuid::isValid($filtre->projetId)) {
            $requete->andWhere('a.projet_id = :projet')->setParameter('projet', $filtre->projetId);
        }
        if (null !== $filtre->ancienneteMinJours) {
            $requete->andWhere('a.ouverte_le <= :limite')->setParameter('limite', $maintenant->modify(\sprintf('-%d days', $filtre->ancienneteMinJours))->format(self::FORMAT_DATE));
        }

        return $requete;
    }

    /** @param array<string, mixed> $l */
    private function vue(array $l): AlerteVue
    {
        return new AlerteVue(
            self::texte($l['id']),
            self::texte($l['projet_id']),
            self::texte($l['projet_nom']),
            self::texte($l['client']),
            self::texte($l['chef_projet_code']),
            self::texte($l['regle']),
            NiveauAlerte::from(self::texte($l['niveau'])),
            self::texteOuNul($l['valeur']),
            self::texteOuNul($l['seuil']),
            self::texteOuNul($l['unite']),
            self::texteOuNul($l['detail']),
            new \DateTimeImmutable(self::texte($l['ouverte_le'])),
            null === $l['close_le'] ? null : new \DateTimeImmutable(self::texte($l['close_le'])),
            self::accuse($l),
            self::report($l),
        );
    }

    /** @param array<string, mixed> $l */
    private static function accuse(array $l): ?AccuseAlerte
    {
        return null === $l['accusee_par'] ? null : new AccuseAlerte(self::texte($l['accusee_par']), new \DateTimeImmutable(self::texte($l['accusee_le'])));
    }

    /** @param array<string, mixed> $l */
    private static function report(array $l): ?ReportAlerte
    {
        if (null === $l['reportee_jusqu_au']) {
            return null;
        }

        return new ReportAlerte(
            new \DateTimeImmutable(self::texte($l['reportee_jusqu_au']), new \DateTimeZone('Europe/Paris')),
            NiveauAlerte::from(self::texte($l['niveau_au_report'])),
            null === $l['report_leve_le'] ? null : new \DateTimeImmutable(self::texte($l['report_leve_le'])),
        );
    }

    /** Jour civil de Paris de l'instant, comparé à la date de retour d'un report. */
    private static function jour(\DateTimeImmutable $maintenant): string
    {
        return $maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d');
    }

    private static function texteOuNul(mixed $valeur): ?string
    {
        return null === $valeur ? null : self::texte($valeur);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
