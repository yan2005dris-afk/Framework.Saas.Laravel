<?php

namespace App\Support;

use DateTimeZone;
use Illuminate\Validation\Rule;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Intl\Currencies;
use Symfony\Component\Intl\Locales;

class RegionalSettings
{
    public static function rules(bool $required = true): array
    {
        $presence = $required ? ['required'] : ['nullable'];

        return [
            'country_code' => [...$presence, 'string', 'size:2', Rule::in(array_keys(Countries::getNames()))],
            'timezone' => [...$presence, 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'currency' => [...$presence, 'string', 'size:3', Rule::in(array_keys(Currencies::getNames()))],
            'locale' => [...$presence, 'string', 'max:16', Rule::in(array_keys(Locales::getNames()))],
        ];
    }
}
