<?php

namespace IndiaPost\DigiPin;

/**
 * DIGIPIN Encoder and Decoder Library
 * Developed by India Post, Department of Posts
 * Released under an Apache-2.0 license for public use
 *
 * This class contains two main static functions:
 *  - DigiPin::encode(lat, lon): Encodes latitude & longitude into a 10-digit alphanumeric DIGIPIN
 *  - DigiPin::decode(digiPin): Decodes a DIGIPIN back into its central latitude & longitude
 */
class DigiPin
{
    /**
     * Allowed DIGIPIN characters grid
     */
    private const DIGIPIN_GRID = [
        ["F", "C", "9", "8"],
        ["J", "3", "2", "7"],
        ["K", "4", "5", "6"],
        ["L", "M", "P", "T"],
    ];

    /**
     * India Post DIGIPIN geographic bounding box
     */
    private const BOUNDS = [
        'minLat' => 2.5,
        'maxLat' => 38.5,
        'minLon' => 63.5,
        'maxLon' => 99.5,
    ];

    /**
     * Encodes latitude and longitude into a continuous 10-character alphanumeric DIGIPIN.
     *
     * @param float $lat Latitude coordinate (between 2.5 and 38.5)
     * @param float $lon Longitude coordinate (between 63.5 and 99.5)
     * @return string 10-character DIGIPIN string (e.g., "4T396F42L7")
     * @throws \InvalidArgumentException If coordinates are out of range
     */
    public static function encode(float $lat, float $lon): string
    {
        if ($lat < self::BOUNDS['minLat'] || $lat > self::BOUNDS['maxLat']) {
            throw new \InvalidArgumentException("Latitude out of range");
        }
        if ($lon < self::BOUNDS['minLon'] || $lon > self::BOUNDS['maxLon']) {
            throw new \InvalidArgumentException("Longitude out of range");
        }

        $minLat = self::BOUNDS['minLat'];
        $maxLat = self::BOUNDS['maxLat'];
        $minLon = self::BOUNDS['minLon'];
        $maxLon = self::BOUNDS['maxLon'];

        $digiPin = "";

        for ($level = 1; $level <= 10; $level++) {
            $latDiv = ($maxLat - $minLat) / 4.0;
            $lonDiv = ($maxLon - $minLon) / 4.0;

            // REVERSED row logic to match official nodejs/IIT grid implementation
            $row = 3 - (int)floor(($lat - $minLat) / $latDiv);
            $col = (int)floor(($lon - $minLon) / $lonDiv);

            $row = max(0, min($row, 3));
            $col = max(0, min($col, 3));

            $digiPin .= self::DIGIPIN_GRID[$row][$col];

            // Update bounds for next level
            $maxLat = $minLat + $latDiv * (4 - $row);
            $minLat = $minLat + $latDiv * (3 - $row);

            $minLon = $minLon + $lonDiv * $col;
            $maxLon = $minLon + $lonDiv;
        }

        return strtoupper($digiPin);
    }

    /**
     * Decodes a 10-character DIGIPIN into its corresponding central latitude and longitude.
     *
     * @param string $digiPin Continuous 10-character DIGIPIN (case-insensitive)
     * @return array Array with 'latitude' and 'longitude' as 6-decimal precision string values
     * @throws \InvalidArgumentException If DIGIPIN is invalid (length, characters, etc.)
     */
    public static function decode(string $digiPin): array
    {
        $pin = strtoupper(trim($digiPin));

        // Length validation
        if (strlen($pin) !== 10) {
            throw new \InvalidArgumentException(
                "Invalid DIGIPIN. DIGIPIN must be a continuous 10-character string."
            );
        }

        // Validate approved DIGIPIN character set
        if (!preg_match('/^[23456789CJKLMPFT]{10}$/', $pin)) {
            throw new \InvalidArgumentException(
                "Invalid DIGIPIN. Only approved DIGIPIN characters (2,3,4,5,6,7,8,9,C,J,K,L,M,P,F,T) are permitted. Spaces, hyphens, and special characters are not allowed."
            );
        }

        $minLat = self::BOUNDS['minLat'];
        $maxLat = self::BOUNDS['maxLat'];
        $minLon = self::BOUNDS['minLon'];
        $maxLon = self::BOUNDS['maxLon'];

        for ($i = 0; $i < 10; $i++) {
            $char = $pin[$i];
            $found = false;
            $ri = -1;
            $ci = -1;

            // Locate character in DIGIPIN grid
            for ($r = 0; $r < 4; $r++) {
                for ($c = 0; $c < 4; $c++) {
                    if (self::DIGIPIN_GRID[$r][$c] === $char) {
                        $ri = $r;
                        $ci = $c;
                        $found = true;
                        break;
                    }
                }
                if ($found) {
                    break;
                }
            }

            if (!$found) {
                throw new \InvalidArgumentException("Invalid character in DIGIPIN");
            }

            $latDiv = ($maxLat - $minLat) / 4.0;
            $lonDiv = ($maxLon - $minLon) / 4.0;

            $lat1 = $maxLat - $latDiv * ($ri + 1);
            $lat2 = $maxLat - $latDiv * $ri;
            $lon1 = $minLon + $lonDiv * $ci;
            $lon2 = $minLon + $lonDiv * ($ci + 1);

            // Update bounding box for next level
            $minLat = $lat1;
            $maxLat = $lat2;
            $minLon = $lon1;
            $maxLon = $lon2;
        }

        $centerLat = ($minLat + $maxLat) / 2.0;
        $centerLon = ($minLon + $maxLon) / 2.0;

        return [
            'latitude' => number_format($centerLat, 6, '.', ''),
            'longitude' => number_format($centerLon, 6, '.', ''),
        ];
    }
}
