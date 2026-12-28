// Règle du bouton « Enregistrer » : actif seulement si la valeur tapée diffère de la valeur enregistrée du lot.
// Même règle que App\Projet\Presentation\Web\ValeurSaisie (PHP), qui fait foi au rendu et à l'enregistrement.

function normaliser(valeur) {
  const texte = String(valeur).trim().replace(',', '.');
  const nombre = Number(texte);

  return texte !== '' && Number.isFinite(nombre) ? String(nombre) : texte;
}

export function differe(saisie, enregistree) {
  const texte = String(saisie).trim();
  if (texte === '') {
    return false;
  }

  return enregistree === undefined || enregistree === null || normaliser(texte) !== normaliser(enregistree);
}
