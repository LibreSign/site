<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Translation;

use App\Support\Translation\FragmentLocale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FragmentLocaleTest extends TestCase
{
    #[DataProvider('paths')]
    public function test_resolves_fragment_locale_without_changing_regular_pages(string $path, string $fallback, string $expected): void
    {
        self::assertSame($expected, FragmentLocale::resolve($path, ['en', 'pt-BR', 'pt', 'fr', 'nb-NO', 'cs', 'ta'], $fallback));
    }

    public static function paths(): iterable
    {
        yield ['/fragments/pt-BR/header', 'en', 'pt-BR'];
        yield ['/fragments/fr/footer/', 'en', 'fr'];
        yield ['/fragments/nb-NO/header', 'en', 'nb-NO'];
        yield ['/fragments/header', 'en', 'en'];
        yield ['/fragments/unsupported/header', 'en', 'en'];
        yield ['/fragments/pt/other', 'en', 'en'];
        yield ['/pt/pricing', 'pt', 'pt'];
        yield ['/posts/article', 'en', 'en'];
    }

    public function test_links_to_the_actual_fragment_paths(): void
    {
        self::assertSame('/fragments/header', FragmentLocale::headerPath('en', 'en'));
        self::assertSame('/fragments/header', FragmentLocale::headerPath('', 'en'));
        self::assertSame('/fragments/pt-BR/header', FragmentLocale::headerPath('pt-BR', 'en'));
        self::assertSame('/fragments/pt/header', FragmentLocale::headerPath('pt', 'en'));
    }
}
