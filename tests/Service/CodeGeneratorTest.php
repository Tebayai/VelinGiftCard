<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Repository\GiftCardRepository;
use App\Service\CodeGenerator;
use PHPUnit\Framework\TestCase;

final class CodeGeneratorTest extends TestCase
{
    public function testProducesTwelveCharactersFromTheAlphabet(): void
    {
        $code = $this->generatorWithFreeCodes()->generate();

        self::assertSame(CodeGenerator::LENGTH, \strlen($code));
        self::assertMatchesRegularExpression(
            '/^['.CodeGenerator::ALPHABET.']{'.CodeGenerator::LENGTH.'}$/',
            $code,
        );
    }

    /**
     * Un code se lit parfois à voix haute ou se recopie à la main : les caractères qui
     * se confondent doivent être absents, pas seulement rares.
     */
    public function testNeverUsesAmbiguousCharacters(): void
    {
        $generator = $this->generatorWithFreeCodes();
        $drawn = '';

        for ($i = 0; $i < 300; ++$i) {
            $drawn .= $generator->generate();
        }

        foreach (['0', '1', 'I', 'L', 'O', 'U'] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $drawn, \sprintf('Le caractère « %s » ne doit jamais sortir.', $forbidden));
        }
    }

    /**
     * Vérifie que le tirage est bien aléatoire sur les douze positions : un générateur
     * qui renverrait une constante, ou qui figerait un caractère, passerait les tests
     * de format ci-dessus sans être utilisable.
     */
    public function testDrawsVariedCodes(): void
    {
        $generator = $this->generatorWithFreeCodes();
        $codes = [];

        for ($i = 0; $i < 500; ++$i) {
            $codes[] = $generator->generate();
        }

        self::assertCount(500, array_unique($codes), 'Deux tirages identiques sur 500 : le hasard est suspect.');

        for ($position = 0; $position < CodeGenerator::LENGTH; ++$position) {
            $atPosition = array_unique(array_map(static fn (string $code): string => $code[$position], $codes));
            self::assertGreaterThan(10, \count($atPosition), \sprintf('La position %d varie trop peu.', $position));
        }
    }

    public function testRetriesWhenTheCodeIsAlreadyTaken(): void
    {
        $repository = $this->createMock(GiftCardRepository::class);
        // Les deux premiers tirages sont déjà pris, le troisième passe.
        $repository->expects(self::exactly(3))
            ->method('codeExists')
            ->willReturnOnConsecutiveCalls(true, true, false);

        $code = (new CodeGenerator($repository))->generate();

        self::assertSame(CodeGenerator::LENGTH, \strlen($code));
    }

    public function testFailsLoudlyWhenNoFreeCodeIsFound(): void
    {
        $repository = $this->createStub(GiftCardRepository::class);
        $repository->method('codeExists')->willReturn(true);

        $this->expectException(\RuntimeException::class);

        (new CodeGenerator($repository))->generate();
    }

    /** Un stub suffit : ces tests portent sur le tirage, pas sur les appels au dépôt. */
    private function generatorWithFreeCodes(): CodeGenerator
    {
        $repository = $this->createStub(GiftCardRepository::class);
        $repository->method('codeExists')->willReturn(false);

        return new CodeGenerator($repository);
    }
}
