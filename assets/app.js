// Point d'entrée des modules JavaScript : Turbo Drive, Stimulus et le contrôleur des Live Components (saisie du reste à faire).

// La CSP (style-src 'self', sans nonce) bloque la balise <style> que Turbo injecte pour sa barre de progression :
// on empêche son insertion pendant le chargement de Turbo, et styles/turbo.css habille .turbo-progress-bar.
// shortcut: la barre n'est créée qu'au chargement de Turbo, qui se fait ici avant toute autre importation ; à revoir si Turbo expose une option dédiée.
const insererAvant = document.head.insertBefore;
document.head.insertBefore = function (noeud, reference) {
  if ('STYLE' === noeud.tagName && noeud.textContent.includes('.turbo-progress-bar')) {
    return noeud;
  }

  return insererAvant.call(this, noeud, reference);
};

try {
  await import('@hotwired/turbo');
  await import('./stimulus_bootstrap.js');
} finally {
  delete document.head.insertBefore;
}
