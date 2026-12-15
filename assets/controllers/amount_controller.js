import { Controller } from '@hotwired/stimulus';

/*
 * Étape 2 : un seul montant à la fois. Choisir une pastille vide « Autre montant »,
 * taper un montant décoche les pastilles. Sans ce contrôleur, le serveur tranche :
 * la saisie libre l'emporte.
 */
export default class extends Controller {
    static targets = ['presets', 'custom'];

    presetChosen() {
        const input = this.customTarget.querySelector('input');
        if (input && input.value !== '') {
            input.value = '';
        }
    }

    customTyped(event) {
        if (event.target.value === '') {
            return;
        }
        this.presetsTarget.querySelectorAll('input[type="radio"]').forEach((radio) => {
            radio.checked = false;
        });
    }
}
