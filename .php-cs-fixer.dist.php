<?php

declare(strict_types=1);

/*
 * Style du projet Vélin.
 *
 * Périmètre : `src/` et `tests/` seulement. `config/`, `public/index.php` et
 * `config/reference.php` sont du code de cadre ou engendré : les reformater
 * ajouterait du bruit aux diffs sans rien apprendre à personne.
 */

$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__.'/src', __DIR__.'/tests']);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@PHP83Migration' => true,

        // Le projet pose déjà `declare(strict_types=1)` dans 49 fichiers sur 50 :
        // l'outil finit le travail au lieu de le laisser à la vigilance humaine.
        'declare_strict_types' => true,

        // Un import par ligne et triés : les conflits de fusion se lisent.
        'global_namespace_import' => ['import_classes' => false, 'import_functions' => false],
        'ordered_imports' => ['sort_algorithm' => 'alpha'],

        // Les tableaux multilignes gardent leur virgule finale : ajouter une entrée
        // ne touche plus la ligne précédente dans le diff.
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],
    ])
    ->setFinder($finder);
