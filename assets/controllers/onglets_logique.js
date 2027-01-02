// Onglet visé par une touche de navigation (flèches, début, fin), en bouclant aux extrémités ; null pour toute autre touche.
export function indexVise(touche, courant, total) {
  switch (touche) {
    case 'ArrowRight':
      return (courant + 1) % total;
    case 'ArrowLeft':
      return (courant - 1 + total) % total;
    case 'Home':
      return 0;
    case 'End':
      return total - 1;
    default:
      return null;
  }
}
