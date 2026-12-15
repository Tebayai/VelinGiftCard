import { Controller } from '@hotwired/stimulus';

/*
 * Aperçu en direct : recopie la saisie dans la carte d'aperçu, à chaque frappe.
 *
 * Toujours par textContent, jamais innerHTML : ce que l'utilisateur tape n'est
 * jamais interprété comme du HTML. Les champs sont reconnus par la fin de leur
 * nom Symfony (theme_step[theme] → [theme]), indépendamment du formulaire.
 */
export default class extends Controller {
    static targets = ['theme', 'amount', 'sender', 'message'];

    update(event) {
        const field = event.target;
        const name = field.name || '';

        if (name.endsWith('[theme]') && field.checked) {
            this.write('theme', field.dataset.label);
        } else if (name.endsWith('[preset]') && field.checked) {
            this.write('amount', field.value);
        } else if (name.endsWith('[customAmount]') && field.value !== '') {
            this.write('amount', field.value);
        } else if (name.endsWith('[senderName]')) {
            this.write('sender', field.value.trim() || '…');
        } else if (name.endsWith('[message]')) {
            this.write('message', field.value.trim() || this.messageTarget.dataset.placeholder);
        }
    }

    write(target, text) {
        const key = `has${target.charAt(0).toUpperCase()}${target.slice(1)}Target`;
        if (this[key]) {
            this[`${target}Target`].textContent = text;
        }
    }
}
