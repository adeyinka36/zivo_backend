<?php

namespace App\Data;

class PredefinedLocations
{
    /** @var array<string, array<string, list<string>>>|null */
    private static ?array $hierarchy = null;

    /**
     * @var list<array{
     *     city: string,
     *     country: string,
     *     country_code: string,
     *     continent: string,
     *     latitude: float,
     *     longitude: float
     * }>|null
     */
    private static ?array $records = null;

    /**
     * @return array<string, array<string, list<string>>>
     */
    public static function getAll(): array
    {
        self::load();

        return self::$hierarchy ?? [];
    }

    /**
     * @return list<array{
     *     city: string,
     *     country: string,
     *     country_code: string,
     *     continent: string,
     *     latitude: float,
     *     longitude: float
     * }>
     */
    public static function records(): array
    {
        self::load();

        return self::$records ?? [];
    }

    /**
     * @return list<string>
     */
    public static function getCitiesByCountry(string $country): array
    {
        foreach (self::getAll() as $countries) {
            if (isset($countries[$country])) {
                return $countries[$country];
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    public static function getCitiesByContinent(string $continent): array
    {
        $allLocations = self::getAll();

        if (! isset($allLocations[$continent])) {
            return [];
        }

        $cities = [];
        foreach ($allLocations[$continent] as $countryCities) {
            $cities = array_merge($cities, $countryCities);
        }

        return array_values(array_unique($cities));
    }

    /**
     * @return list<string>
     */
    public static function getCountriesByContinent(string $continent): array
    {
        $allLocations = self::getAll();

        return array_keys($allLocations[$continent] ?? []);
    }

    /**
     * @return array{continent: string|null, country: string|null, city: string|null}
     */
    public static function findLocation(string $city, ?string $country = null, ?string $continent = null): array
    {
        $allLocations = self::getAll();

        if ($continent && $country) {
            if (isset($allLocations[$continent][$country]) && in_array($city, $allLocations[$continent][$country], true)) {
                return [
                    'continent' => $continent,
                    'country' => $country,
                    'city' => $city,
                ];
            }
        } elseif ($country) {
            foreach ($allLocations as $cont => $countries) {
                if (isset($countries[$country]) && in_array($city, $countries[$country], true)) {
                    return [
                        'continent' => $cont,
                        'country' => $country,
                        'city' => $city,
                    ];
                }
            }
        } else {
            foreach ($allLocations as $cont => $countries) {
                foreach ($countries as $coun => $cities) {
                    if (in_array($city, $cities, true)) {
                        return [
                            'continent' => $cont,
                            'country' => $coun,
                            'city' => $city,
                        ];
                    }
                }
            }
        }

        return [
            'continent' => null,
            'country' => null,
            'city' => null,
        ];
    }

    private static function load(): void
    {
        if (self::$records !== null) {
            return;
        }

        $worldPath = database_path('data/world_locations.php');
        $coordsPath = database_path('data/city_coordinates.php');

        $world = is_file($worldPath) ? require $worldPath : [];
        $coords = is_file($coordsPath) ? require $coordsPath : [];

        if (! is_array($world)) {
            $world = [];
        }
        if (! is_array($coords)) {
            $coords = [];
        }

        $records = [];
        $hierarchy = [];
        $seen = [];

        foreach ($world as $row) {
            if (! is_array($row)) {
                continue;
            }

            $city = trim((string) ($row['city'] ?? ''));
            $country = trim((string) ($row['country_name'] ?? ''));
            $continent = trim((string) ($row['continent'] ?? ''));
            $countryCode = strtoupper(trim((string) ($row['country_code'] ?? '')));

            if ($city === '' || $country === '' || $continent === '') {
                continue;
            }

            $uniqueKey = $country.'|'.$city;
            if (isset($seen[$uniqueKey])) {
                continue;
            }
            $seen[$uniqueKey] = true;

            $coordKey = $city.'|'.$countryCode;
            $latitude = 0.0;
            $longitude = 0.0;
            if (isset($coords[$coordKey]) && is_array($coords[$coordKey]) && count($coords[$coordKey]) >= 2) {
                $latitude = (float) $coords[$coordKey][0];
                $longitude = (float) $coords[$coordKey][1];
            }

            $records[] = [
                'city' => $city,
                'country' => $country,
                'country_code' => $countryCode !== '' ? $countryCode : (string) (CountryCodes::getCountryCode($country) ?? ''),
                'continent' => $continent,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ];

            $hierarchy[$continent][$country][] = $city;
        }

        self::$records = $records;
        self::$hierarchy = $hierarchy;
    }
}
