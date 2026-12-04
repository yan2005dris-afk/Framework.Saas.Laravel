<?php

namespace Tests\Feature;

use App\Support\RegionalSettings;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RegionalSettingsTest extends TestCase
{
    public function test_iso_and_iana_regional_settings_are_accepted(): void
    {
        $validator = Validator::make([
            'country_code' => 'EC',
            'timezone' => 'America/Guayaquil',
            'currency' => 'USD',
            'locale' => 'es_EC',
        ], RegionalSettings::rules());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }

    public function test_unknown_iso_codes_and_timezone_are_rejected(): void
    {
        $validator = Validator::make([
            'country_code' => 'ZZ',
            'timezone' => 'Mars/Olympus',
            'currency' => 'ZZZ',
            'locale' => 'zz_ZZ',
        ], RegionalSettings::rules());

        $this->assertTrue($validator->fails());
        foreach (['country_code', 'timezone', 'currency', 'locale'] as $attribute) {
            $this->assertTrue($validator->errors()->has($attribute), "Expected {$attribute} to fail validation.");
        }
    }
}
