<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Uid\Uuid;

#[AsAlias(ControlesAlertesRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'controle_alertes'])]
final readonly class DbalControlesAlertesRepository implements ControlesAlertesRepository
{
    private const string FORMAT_DATE = 'Y-m-d H:i:sP';
    private const string COLONNES = 'id, demarre_le, termine_le, projets_evalues, echecs, resultat';

    public function __construct(private Connection $connexion) {}

    public function identifiantSuivant(): string
    {
        return Uuid::v7()->toRfc4122();
    }

    public function enregistrer(ControleAlertes $controle): void
    {
        $this->connexion->insert('controle_alertes', [
            'id' => $controle->id,
            'demarre_le' => $controle->demarreLe->format(self::FORMAT_DATE),
            'termine_le' => $controle->termineLe->format(self::FORMAT_DATE),
            'projets_evalues' => $controle->projetsEvalues,
            'echecs' => $controle->echecs,
            'resultat' => $controle->resultat->value,
        ]);
    }

    public function dernier(): ?ControleAlertes
    {
        return $this->lire('SELECT ' . self::COLONNES . ' FROM controle_alertes ORDER BY termine_le DESC, id DESC LIMIT 1');
    }

    public function dernierReussi(): ?ControleAlertes
    {
        return $this->lire('SELECT ' . self::COLONNES . " FROM controle_alertes WHERE resultat = 'reussi' ORDER BY termine_le DESC, id DESC LIMIT 1");
    }

    private function lire(string $sql): ?ControleAlertes
    {
        $l = $this->connexion->fetchAssociative($sql);
        if (false === $l) {
            return null;
        }

        return new ControleAlertes(
            self::texte($l['id']),
            new \DateTimeImmutable(self::texte($l['demarre_le'])),
            new \DateTimeImmutable(self::texte($l['termine_le'])),
            \is_int($l['projets_evalues']) ? $l['projets_evalues'] : 0,
            \is_int($l['echecs']) ? $l['echecs'] : 0,
            ResultatControle::from(self::texte($l['resultat'])),
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
