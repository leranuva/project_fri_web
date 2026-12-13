<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

final class TariffCatalogSearch
{
    public static function apply(Builder $query, string $text, bool $childrenOnly = false): void
    {
        if (preg_match('/^[0-9.\s]+$/D', $text)) {
            $code = preg_replace('/[^0-9]/', '', $text);
            if (strlen($code) < 2 || strlen($code) > 10) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where('code', 'like', $code.'%');
            if ($childrenOnly) {
                $query->where('code', '!=', $code);
            }

            return;
        }

        $terms = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($text)), -1, PREG_SPLIT_NO_EMPTY);
        $terms = array_values(array_filter($terms, fn (string $term): bool => strlen($term) >= 2));
        if ($terms === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        foreach (array_slice($terms, 0, 8) as $term) {
            $query->where('search_text', 'like', '%'.$term.'%');
        }
    }
}
