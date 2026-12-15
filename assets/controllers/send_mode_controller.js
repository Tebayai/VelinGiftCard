import { Controller } from '@hotwired/stimulus';

/*
 * Étape 4 : les champs de date et d'heure n'apparaissent que si l'on choisit
 * « Programmer », et le bouton change de verbe (wireframe S4, envoi programmé).
 *
 * Le gabarit les affiche par défaut : sans JavaScript, rien n'est caché.
 * Posé sur toute la page du tunnel, il ne fait rien aux étapes sans ces cibles.
 */
export default class extends Controller {
    static targets = ['schedule', 'submit'];

    connect() {
        this.sync();
    }

    sync() {
        if (!this.hasScheduleTarget) {
            return;
        }

        const chosen = this.element.querySelector('input[type="radio"][value="later"]');
        const later = chosen ? chosen.checked : false;

        this.scheduleTarget.hidden = !later;
        if (this.hasSubmitTarget) {
            this.submitTarget.textContent = later ? 'Programmer l’envoi' : 'Envoyer la carte';
        }
    }
}
