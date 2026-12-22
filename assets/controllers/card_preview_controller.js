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
 *
 * Cibles au pluriel : à l'étape 4, la page porte deux rendus de la carte — l'un dans
 * le flux pour mobile, l'autre dans la colonne de droite pour le grand écran, un seul
 * affiché à la fois. Les deux doivent suivre la saisie, sans quoi la mauvaise copie
 * resterait figée selon la largeur de l'écran.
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
            this.writeMessage(field.value.trim());
        }
    }

    showMotif(theme) {
        // Scope limité aux SVG d'aperçu : les cartes de thème de l'étape 1 portent
        // elles aussi un [data-motif], et les masquer les viderait de leur illustration.
        this.motifsTargets.forEach((svg) => {
            svg.querySelectorAll('[data-motif]').forEach((group) => {
                group.classList.toggle('hidden', group.dataset.motif !== theme);
            });
        });
    }

    writeMessage(text) {
        // Chaque copie porte son propre texte de remplacement : on le relit sur elle.
        this.messageTargets.forEach((node) => {
            node.textContent = text || node.dataset.placeholder;
        });
    }

    write(target, text) {
        this[`${target}Targets`].forEach((node) => {
            node.textContent = text;
        });
    }
}
