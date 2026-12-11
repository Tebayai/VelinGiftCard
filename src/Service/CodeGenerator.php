<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\GiftCardRepository;

/**
 * Fabrique le code public d'une carte.
 *
 * Deux exigences :
 * - non devinable, donc tiré de random_int() (générateur cryptographique) et jamais
 *   dérivé de l'id, sans quoi il suffirait d'incrémenter un nombre pour lire les
 *   cartes des autres ;
 * - lisible à l'œil et à l'oreille, donc en majuscules et sans les caractères qui se
 *   confondent (0 et O, 1 et I et L, U et V).
 *
 * Le format vient des wireframes : douze caractères dans l'URL (/carte/K7M2QX9TPA4B),
 * affichés par groupes de quatre sur le PDF.
 */
final class CodeGenerator
{
    /** 30 caractères : les 36 alphanumériques moins 0, 1, I, L, O et U. */
    public const string ALPHABET = '23456789ABCDEFGHJKMNPQRSTVWXYZ';

    public const int LENGTH = 12;

    /**
     * 30^12, soit près de 59 bits : une collision est très improbable. La boucle n'est
     * donc pas une stratégie, c'est un filet. L'unicité réelle est garantie par l'index
     * unique de la colonne, pas par cette vérification.
     */
    private const int MAX_ATTEMPTS = 10;

    public function __construct(private readonly GiftCardRepository $giftCards)
    {
    }

    public function generate(): string
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; ++$attempt) {
            $code = $this->draw();

            if (!$this->giftCards->codeExists($code)) {
                return $code;
            }
        }

        throw new \RuntimeException(\sprintf(
            'Impossible de produire un code unique en %d tentatives.',
            self::MAX_ATTEMPTS,
        ));
    }

    private function draw(): string
    {
        $lastIndex = \strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < self::LENGTH; ++$i) {
            // random_int() plutôt que rand() : seul le premier est imprévisible.
            $code .= self::ALPHABET[random_int(0, $lastIndex)];
        }

        return $code;
    }
}
