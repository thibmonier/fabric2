<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Presentation;

use App\Integration\Application\DeposerFichier;
use App\Integration\Domain\FichierInvalide;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

/**
 * Lit un dépôt multipart (`source`, `type`, `fichier`) de l'écran comme de l'API et le traduit en commande.
 * Contrôle ici ce qui dépend de HTTP (erreur d'envoi, extension, type MIME détecté) ; le contenu est vérifié par l'adaptateur.
 * Le nom envoyé par le navigateur n'est jamais réutilisé.
 */
final readonly class RequeteDepot
{
    private const array TYPES_MIME = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'];

    /** @throws FichierInvalide */
    public function commande(Request $requete): DeposerFichier
    {
        $fichier = $requete->files->get('fichier');
        if (!$fichier instanceof UploadedFile) {
            throw FichierInvalide::absent();
        }
        $this->controler($fichier);

        return new DeposerFichier(
            $requete->request->getString('source'),
            $requete->request->getString('type'),
            $fichier->getPathname(),
            $this->nomAffichable($fichier),
        );
    }

    // Nom pour l'affichage seulement : sans chemin ni caractère de contrôle, borné à la taille de la colonne.
    private function nomAffichable(UploadedFile $fichier): ?string
    {
        $nom = trim((string) preg_replace('/[[:cntrl:]]+/u', '', basename(str_replace('\\', '/', $fichier->getClientOriginalName()))));

        return '' === $nom ? null : mb_substr($nom, 0, 255);
    }

    private function controler(UploadedFile $fichier): void
    {
        if (\in_array($fichier->getError(), [\UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE], true)) {
            throw FichierInvalide::tropVolumineux();
        }
        if (!$fichier->isValid() || 0 === $fichier->getSize()) {
            throw FichierInvalide::illisible();
        }
        if ('csv' !== strtolower($fichier->getClientOriginalExtension()) || !\in_array($this->typeMime($fichier), self::TYPES_MIME, true)) {
            throw FichierInvalide::pasUnCsv();
        }
    }

    // finfo lit le contenu : le type annoncé par le navigateur n'est pas fiable. (symfony/mime n'est pas installé.)
    private function typeMime(UploadedFile $fichier): string|false
    {
        return (new \finfo(\FILEINFO_MIME_TYPE))->file($fichier->getPathname());
    }
}
