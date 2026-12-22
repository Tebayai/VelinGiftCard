import { Controller } from '@hotwired/stimulus';

/*
 * Aperçu en direct : recopie la saisie dans la carte d'aperçu, à chaque frappe.
 *
 * Toujours par textContent, jamais innerHTML : ce que l'utilisateur tape n'est
 * jamais interprété comme du HTML. Les champs sont reconnus par la fin de leur
 * nom Symfony (theme_step[theme] → [theme]), indépendamment du formulaire.
 *
 * Le thème ne change pas du texte mais un dessin : les trois motifs sont déjà dans
 * le SVG (composant CardMotif, `all`), on ne fait que basculer celui qui est visible.
 */
export default class extends Controller {
    static targets = ['motifs', 'amount', 'sender', 'message'];

    update(event) {
        const field = event.target;
        const name = field.name || '';

        if (name.endsWith('[theme]') && field.checked) {
            this.showMotif(field.value);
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

    showMotif(theme) {
        // Scope limité au SVG de l'aperçu : les cartes de thème de l'étape 1 portent
        // elles aussi un [data-motif], et les masquer les viderait de leur illustration.
        if (!this.hasMotifsTarget) {
            return;
        }

        this.motifsTarget.querySelectorAll('[data-motif]').forEach((group) => {
            group.classList.toggle('hidden', group.dataset.motif !== theme);
        });
    }

    write(target, text) {
        const key = `has${target.charAt(0).toUpperCase()}${target.slice(1)}Target`;
        if (this[key]) {
            this[`${target}Target`].textContent = text;
        }
    }
}
