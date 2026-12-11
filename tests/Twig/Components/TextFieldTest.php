<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\TextField;
use PHPUnit\Framework\TestCase;

final class TextFieldTest extends TestCase
{
    public function testIdIsDerivedFromTheNameWhenNotGiven(): void
    {
        $field = new TextField();
        $field->name = 'recipientEmail';

        self::assertSame('f-recipientEmail', $field->fieldId());
    }

    public function testExplicitIdWins(): void
    {
        $field = new TextField();
        $field->name = 'recipientEmail';
        $field->id = 'destinataire-mail';

        self::assertSame('destinataire-mail', $field->fieldId());
    }

    public function testNoDescribedByWithoutHelpNorError(): void
    {
        $field = new TextField();
        $field->name = 'amount';

        self::assertNull($field->describedBy());
    }

    public function testHelpAndErrorAreBothAnnounced(): void
    {
        $field = new TextField();
        $field->name = 'senderName';
        $field->help = 'Il signera la carte.';
        $field->error = 'Indiquez votre prénom.';

        self::assertSame('f-senderName-aide f-senderName-erreur', $field->describedBy());
    }

    public function testErrorStateDoublesTheBorderInsteadOfOnlyRecolouringIt(): void
    {
        $field = new TextField();
        $field->name = 'recipientEmail';
        self::assertStringContainsString('border-bordure', $field->inputClasses());

        $field->error = 'Adresse incomplète.';
        self::assertTrue($field->hasError());
        self::assertStringContainsString('border-2', $field->inputClasses());
        self::assertStringContainsString('border-erreur', $field->inputClasses());
    }

    public function testEmptyStringIsNotAnError(): void
    {
        $field = new TextField();
        $field->name = 'amount';
        $field->error = '';

        self::assertFalse($field->hasError());
    }
}
