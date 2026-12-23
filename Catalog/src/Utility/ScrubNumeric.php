<?php

namespace App\Utility\ProductIdentifiers;

class ScrubNumeric
{
    public function scrub(string $term): array
    {
        $set = str_split($term);
        $set = array_filter($set, 'is_numeric');

        return array_map('intval', $set);
    }
}
