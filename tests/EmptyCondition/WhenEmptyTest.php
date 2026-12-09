<?php

declare(strict_types=1);

namespace EmptyCondition;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiisoft\Validator\EmptyCondition\WhenEmpty;

final class WhenEmptyTest extends TestCase
{
    public function testDefault(): void
    {
        $condition = new WhenEmpty();

        $result = $condition('test');

        $this->assertFalse($result);
    }

    public static function dataMultibyteTrim(): array
    {
        return [
            'empty string' => [true, ''],
            'ascii whitespace' => [true, " \t\n\r\0\x0B"],
            'no-break space' => [true, "\u{A0}"],
            'ideographic space' => [true, "\u{3000}"],
            'mixed unicode whitespace' => [
                true,
                "\u{A0}\u{1680}\u{2000}\u{200A}\u{2028}\u{2029}\u{202F}\u{205F}\u{3000}\u{85}\u{180E} ",
            ],
            'text surrounded by unicode whitespace' => [false, "\u{A0}test\u{3000}"],
            'non-whitespace multibyte' => [false, 'тест'],
            'zero-width space is not trimmed' => [false, "\u{200B}"],
            'invalid utf-8' => [false, "\xC3"],
            'invalid utf-8 with ascii whitespace' => [false, " \xC3 "],
        ];
    }

    #[DataProvider('dataMultibyteTrim')]
    public function testMultibyteTrim(bool $expected, string $value): void
    {
        $condition = new WhenEmpty(trimString: true, multibyte: true);

        $this->assertSame($expected, $condition($value));
    }

    public function testMultibyteIgnoredWithoutTrimString(): void
    {
        $condition = new WhenEmpty(multibyte: true);

        $this->assertFalse($condition(" \u{A0}"));
    }

    public static function dataTrimWithoutMultibyte(): array
    {
        return [
            'ascii whitespace' => [true, " \t\n\r\0\x0B"],
            'no-break space' => [false, "\u{A0}"],
            'ideographic space' => [false, "\u{3000}"],
        ];
    }

    #[DataProvider('dataTrimWithoutMultibyte')]
    public function testTrimWithoutMultibyte(bool $expected, string $value): void
    {
        $condition = new WhenEmpty(trimString: true);

        $this->assertSame($expected, $condition($value));
    }
}
