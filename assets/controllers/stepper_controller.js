import { Controller } from '@hotwired/stimulus';

/*
 * Après un changement d'étape, amène l'étape active à l'écran et y place le focus,
 * pour que le lecteur d'écran annonce « Étape 2 sur 4, en cours : Montant ».
 * Après une soumission refusée, c'est le résumé d'erreurs qui reçoit le focus.
 *
 * Turbo remonte en haut de page à chaque rendu. « nearest » : on ne défile que si
 * l'étape active (ou le résumé) est hors de l'écran, sans masquer l'en-tête pour rien.
 * Défilement instantané quand l'utilisateur a demandé moins de mouvement.
 */
export default class extends Controller {
    static targets = ['heading', 'summary'];
    static values = { focus: String };

    connect() {
        const target = this.focusValue === 'errors' && this.hasSummaryTarget
            ? this.summaryTarget
            : (this.focusValue === 'heading' && this.hasHeadingTarget ? this.headingTarget : null);

        if (!target) {
            return;
        }

        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        target.focus({ preventScroll: true });
        target.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
    }
}
