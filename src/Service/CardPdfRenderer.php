<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\GiftCard;
use App\Enum\Theme;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

/**
 * La carte en PDF (wireframe P1), A5 paysage, à garder ou à imprimer.
 *
 * Le rendu est coupé en deux : `html()` produit le document, `render()` le passe à Dompdf.
 * Le gabarit se teste donc sans PDF, et la page d'aperçu du styleguide affiche exactement
 * ce que Dompdf recevra, aux chemins près.
 *
 * Le PDF est une version **statique** : ni animation, ni SVG. Ce n'est pas la version
 * accessible de la carte — Dompdf ne produit pas de document balisé — c'est un souvenir.
 * La page `/carte/{code}` reste le chemin principal.
 */
final readonly class CardPdfRenderer
{
    public function __construct(
        private Environment $twig,
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
        #[Autowire(param: 'kernel.cache_dir')]
        private string $cacheDir,
    ) {
    }

    /** Le HTML qui part dans Dompdf : chemins de fichiers, pas d'URL. */
    public function html(GiftCard $card): string
    {
        $theme = $card->getTheme();

        if (null === $theme) {
            throw new \LogicException(sprintf('La carte %s n\'a pas de thème, elle ne peut pas être rendue.', $card->getCode()));
        }

        return $this->twig->render('pdf/card.html.twig', [
            'code' => $card->getFormattedCode(),
            'message' => $card->getMessage(),
            'amount' => $card->getAmount(),
            'sender_name' => $card->getSenderName(),
            'motif_path' => $this->motifPath($theme),
            'motif_alt' => $theme->illustrationLabel(),
            'fonts' => $this->fontPaths(),
        ]);
    }

    public function render(GiftCard $card): string
    {
        $dompdf = new Dompdf($this->options());
        $dompdf->setPaper('a5', 'landscape');
        $dompdf->addInfo('Title', sprintf('Carte Vélin %s', $card->getFormattedCode()));
        $dompdf->addInfo('Author', 'Vélin');
        $dompdf->loadHtml($this->html($card), 'UTF-8');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /** `velin-K7M2-QX9T-PA4B.pdf` : le code groupé par quatre, comme sur le document. */
    public function filename(GiftCard $card): string
    {
        return sprintf('velin-%s.pdf', $card->getFormattedCode());
    }

    /**
     * Les trois fichiers de polices, en chemins absolus. Dompdf les convertit une fois
     * et les range dans son cache ; voir `assets/fonts/README.md`.
     *
     * @return array<string, string>
     */
    public function fontPaths(): array
    {
        $dir = 'file://'.$this->projectDir.'/assets/fonts/';

        return [
            'titre' => $dir.'CormorantGaramond-SemiBold.ttf',
            'titre_italique' => $dir.'CormorantGaramond-MediumItalic.ttf',
            'corps' => $dir.'Jost-Regular.ttf',
        ];
    }

    /** Le motif du thème, en PNG : le même fichier que l'e-mail (ni SVG ni animation ici). */
    public function motifPath(Theme $theme): string
    {
        return sprintf('%s/assets/images/motifs/%s.png', $this->projectDir, $theme->value);
    }

    private function options(): Options
    {
        // Dompdf écrit ses polices converties et ses fichiers temporaires là où on les lui
        // donne. Sans cela, il écrit dans vendor/, qui est en lecture seule en production.
        $cache = $this->cacheDir.'/dompdf';
        if (!is_dir($cache) && !mkdir($cache, 0o777, true) && !is_dir($cache)) {
            throw new \RuntimeException(sprintf('Impossible de créer le cache de Dompdf : %s', $cache));
        }

        $options = new Options();
        $options->setFontDir($cache);
        $options->setFontCache($cache);
        $options->setTempDir($cache);

        // Le message vient de l'utilisateur ou de l'IA : contenu non fiable. Dompdf ne doit
        // aller chercher aucune URL, et ne lire que nos images et nos polices.
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot([$this->projectDir.'/assets']);

        // Repli si une police de la charte ne se charge pas : une serif, jamais du sans-serif.
        $options->setDefaultFont('dejavu serif');

        return $options;
    }
}
