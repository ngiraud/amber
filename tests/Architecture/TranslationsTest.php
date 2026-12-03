<?php

declare(strict_types=1);

use App\Enums\AvailableLocale;
use Illuminate\Support\Arr;

pest()->group('architecture');

/**
 * @return list<string>
 */
function translationKeys(string $locale): array
{
    $keys = array_keys(Arr::dot(require dirname(__DIR__, 2)."/lang/{$locale}/app.php"));

    sort($keys);

    return $keys;
}

it('translates every key in every language', function (AvailableLocale $locale) {
    $reference = translationKeys('en');
    $keys = translationKeys($locale->value);

    expect(array_values(array_diff($reference, $keys)))->toBe([])
        ->and(array_values(array_diff($keys, $reference)))->toBe([]);
})->with(AvailableLocale::cases());
