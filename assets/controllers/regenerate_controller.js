import { Controller } from '@hotwired/stimulus';

/*
 * Étape 4, état « chargement » (wireframe S4) : pendant que l'IA écrit, les actions
 * sont désactivées et l'attente est annoncée.
 *
 * Sans JavaScript, la page se recharge simplement : l'indicateur du navigateur suffit,
 * et rien n'est caché au départ. Posé sur toute la page du tunnel, ce contrôleur ne
 * fait rien aux étapes sans ses cibles.
 *
 * La carte ne bouge pas : le Loader prend la place du seul lien « Régénérer », pas
 * celle de l'aperçu. Pas de saut de mise en page, comme le demande le wireframe.
 */
export default class extends Controller {
    static targets = ['loader', 'trigger', 'action'];

    start() {
        if (!this.hasLoaderTarget) {
            return;
        }

        // Après la soumission : un bouton désactivé dans le même tour de boucle
        // annulerait l'envoi du formulaire dans plusieurs navigateurs.
        window.setTimeout(() => {
            this.loaderTarget.hidden = false;

            if (this.hasTriggerTarget) {
                this.triggerTarget.hidden = true;
            }

            this.actionTargets.forEach((action) => {
                action.setAttribute('aria-disabled', 'true');
                action.disabled = true;
            });
        }, 0);
    }
}
