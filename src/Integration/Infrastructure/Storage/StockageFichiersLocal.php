<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Storage;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\StockageFichiers;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Dossier hors webroot (var/), nom généré, droits 0600 : le nom d'origine du fichier n'est jamais utilisé. */
#[AsAlias(StockageFichiers::class)]
final readonly class StockageFichiersLocal implements StockageFichiers
{
    public function __construct(private string $dossier) {}

    public function empreinte(string $chemin): string
    {
        $empreinte = hash_file('sha256', $chemin);

        return false === $empreinte ? throw FichierInvalide::illisible() : $empreinte;
    }

    public function conserver(string $cheminTemporaire): string
    {
        if (!is_dir($this->dossier) && !mkdir($this->dossier, 0o700, true) && !is_dir($this->dossier)) {
            throw new \RuntimeException('Dossier des imports impossible à créer.');
        }

        $emplacement = \sprintf('%s/%s.csv', $this->dossier, bin2hex(random_bytes(16)));
        if (!copy($cheminTemporaire, $emplacement)) {
            throw FichierInvalide::illisible();
        }
        chmod($emplacement, 0o600);

        return $emplacement;
    }

    public function supprimer(string $emplacement): void
    {
        // Seuls les fichiers de ce dossier sont supprimables, quel que soit le contenu du message.
        if (dirname($emplacement) === $this->dossier && is_file($emplacement)) {
            unlink($emplacement);
        }
    }
}
