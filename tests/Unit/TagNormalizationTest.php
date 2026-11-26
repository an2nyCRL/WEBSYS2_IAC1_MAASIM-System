<?php

namespace Tests\Unit;

use App\Models\Tag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TagNormalizationTest extends TestCase
{
    #[DataProvider('tagNames')]
    public function test_tag_names_are_normalized_without_a_database(string $input, string $expected): void
    {
        $this->assertSame($expected, Tag::normalizeName($input));
    }

    public static function tagNames(): array
    {
        return [
            'trim and lower case' => ['  PRINT-READY  ', 'print-ready'],
            'collapse whitespace' => ["  Q3\t  Campaign\n ", 'q3 campaign'],
            'unicode brand names' => ['  CAFÉ  DESIGN ', 'café design'],
            'empty input' => ['   ', ''],
        ];
    }
}
