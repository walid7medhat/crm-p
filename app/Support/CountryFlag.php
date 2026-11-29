<?php

namespace App\Support;

/**
 * Compact nationality → flag emoji for premium notifications.
 * Nationality is usually a country display name (DealForm / nationalityOptions).
 */
class CountryFlag
{
    /** @var array<string, string> lowercase name/alias => ISO 3166-1 alpha-2 */
    private const NAME_TO_ISO = [
        'united arab emirates' => 'AE',
        'uae' => 'AE',
        'emirates' => 'AE',
        'saudi arabia' => 'SA',
        'egypt' => 'EG',
        'india' => 'IN',
        'pakistan' => 'PK',
        'jordan' => 'JO',
        'lebanon' => 'LB',
        'syria' => 'SY',
        'iraq' => 'IQ',
        'kuwait' => 'KW',
        'qatar' => 'QA',
        'bahrain' => 'BH',
        'oman' => 'OM',
        'united kingdom' => 'GB',
        'uk' => 'GB',
        'great britain' => 'GB',
        'united states' => 'US',
        'usa' => 'US',
        'united states of america' => 'US',
        'russia' => 'RU',
        'china' => 'CN',
        'turkey' => 'TR',
        'türkiye' => 'TR',
        'iran' => 'IR',
        'philippines' => 'PH',
        'nigeria' => 'NG',
        'canada' => 'CA',
        'australia' => 'AU',
        'germany' => 'DE',
        'france' => 'FR',
        'italy' => 'IT',
        'spain' => 'ES',
        'morocco' => 'MA',
        'tunisia' => 'TN',
        'algeria' => 'DZ',
        'sudan' => 'SD',
        'yemen' => 'YE',
        'palestine' => 'PS',
        'bangladesh' => 'BD',
        'sri lanka' => 'LK',
        'nepal' => 'NP',
        'south africa' => 'ZA',
        'kenya' => 'KE',
        'ethiopia' => 'ET',
        'brazil' => 'BR',
        'mexico' => 'MX',
        'japan' => 'JP',
        'south korea' => 'KR',
        'korea' => 'KR',
        'netherlands' => 'NL',
        'belgium' => 'BE',
        'switzerland' => 'CH',
        'sweden' => 'SE',
        'norway' => 'NO',
        'denmark' => 'DK',
        'ireland' => 'IE',
        'new zealand' => 'NZ',
        'singapore' => 'SG',
        'malaysia' => 'MY',
        'indonesia' => 'ID',
        'thailand' => 'TH',
        'vietnam' => 'VN',
        'portugal' => 'PT',
        'greece' => 'GR',
        'poland' => 'PL',
        'ukraine' => 'UA',
        'afghanistan' => 'AF',
        'azerbaijan' => 'AZ',
        'kazakhstan' => 'KZ',
        'uzbekistan' => 'UZ',
    ];

    public static function isoFromNationality(?string $nationality): ?string
    {
        $value = trim((string) $nationality);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^[a-z]{2}$/i', $value)) {
            return strtoupper($value);
        }

        $key = strtolower($value);

        return self::NAME_TO_ISO[$key] ?? null;
    }

    public static function emojiFromIso(?string $iso): string
    {
        $code = strtoupper(trim((string) $iso));
        if (! preg_match('/^[A-Z]{2}$/', $code) || $code === 'ZZ') {
            return '';
        }

        $chars = str_split($code);

        return mb_chr(0x1F1E6 - ord('A') + ord($chars[0]))
            .mb_chr(0x1F1E6 - ord('A') + ord($chars[1]));
    }

    public static function emojiFromNationality(?string $nationality): string
    {
        return self::emojiFromIso(self::isoFromNationality($nationality));
    }
}
