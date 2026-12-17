<?php

namespace App\Support;

/**
 * UAE emirates for checkout and address forms.
 */
class Emirates
{
    /** @var array<string, string> */
    public const OPTIONS = [
        'Abu Dhabi' => 'Abu Dhabi',
        'Dubai' => 'Dubai',
        'Sharjah' => 'Sharjah',
        'Ajman' => 'Ajman',
        'Umm Al Quwain' => 'Umm Al Quwain',
        'Ras Al Khaimah' => 'Ras Al Khaimah',
        'Fujairah' => 'Fujairah',
    ];

    /** @return list<string> */
    public static function values(): array
    {
        return array_keys(self::OPTIONS);
    }
}
