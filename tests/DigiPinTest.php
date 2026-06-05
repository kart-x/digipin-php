<?php

namespace IndiaPost\DigiPin\Tests;

use PHPUnit\Framework\TestCase;
use IndiaPost\DigiPin\DigiPin;

class DigiPinTest extends TestCase
{
    /**
     * Test encoding coordinates to DIGIPIN.
     */
    public function testEncode(): void
    {
        // Example from README: 13.11179621, 80.20264269 should encode to 4T396F42L7
        $digiPin = DigiPin::encode(13.11179621, 80.20264269);
        $this->assertEquals("4T396F42L7", $digiPin);
    }

    /**
     * Test decoding DIGIPIN to coordinates.
     */
    public function testDecode(): void
    {
        // Example from README: 4P3JK852C9 should decode to center point (approx. 12.971601, 77.594584)
        $coords = DigiPin::decode("4P3JK852C9");
        $this->assertEquals("12.971601", $coords['latitude']);
        $this->assertEquals("77.594584", $coords['longitude']);
    }

    /**
     * Test round-trip consistency (Encode -> Decode -> Encode).
     */
    public function testRoundTrip(): void
    {
        $lat = 13.11179621;
        $lon = 80.20264269;

        $digiPin = DigiPin::encode($lat, $lon);
        $coords = DigiPin::decode($digiPin);

        $newDigiPin = DigiPin::encode((float)$coords['latitude'], (float)$coords['longitude']);
        $this->assertEquals($digiPin, $newDigiPin);
    }

    /**
     * Test latitude out of bounds exceptions.
     */
    public function testLatitudeOutOfBounds(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Latitude out of range");
        DigiPin::encode(1.0, 80.0);
    }

    /**
     * Test longitude out of bounds exceptions.
     */
    public function testLongitudeOutOfBounds(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Longitude out of range");
        DigiPin::encode(10.0, 100.0);
    }

    /**
     * Test invalid DIGIPIN string length.
     */
    public function testInvalidDigiPinLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid DIGIPIN. DIGIPIN must be a continuous 10-character string.");
        DigiPin::decode("4T396F");
    }

    /**
     * Test invalid DIGIPIN characters.
     */
    public function testInvalidDigiPinCharacters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid DIGIPIN. Only approved DIGIPIN characters");
        DigiPin::decode("4T396F42L0"); // '0' is not in the approved character set
    }
}
