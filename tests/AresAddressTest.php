<?php

namespace Vlada\AresApi\Tests;

use PHPUnit\Framework\TestCase;
use Vlada\AresApi\AresAddress;

class AresAddressTest extends TestCase
{
    private function createAddressData($xmlContent)
    {
        return simplexml_load_string($xmlContent);
    }

    public function testGetCityWithDifferentPart()
    {
        $xml = '<AA><N>Praha</N><NCO>Staré Město</NCO></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('Praha - Staré Město', $address->getCity());
    }

    public function testGetCityWithSamePart()
    {
        $xml = '<AA><N>Brno</N><NCO>Brno</NCO></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('Brno', $address->getCity());
    }

    public function testGetCityWithEmptyPart()
    {
        $xml = '<AA><N>Ostrava</N></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('Ostrava', $address->getCity());
    }

    public function testGetStreetNamePresent()
    {
        $xml = '<AA><N>Praha</N><NU>Dlouhá</NU></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('Dlouhá', $address->getStreetName());
    }

    public function testGetStreetNameMissing()
    {
        // Should fallback to City
        $xml = '<AA><N>Malá Lhota</N></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('Malá Lhota', $address->getStreetName());
    }

    public function testGetStreetNumberWithOrientation()
    {
        $xml = '<AA><CD>123</CD><CO>45</CO></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('123/45', $address->getStreetNumber());
    }

    public function testGetStreetNumberWithoutOrientation()
    {
        $xml = '<AA><CD>100</CD></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('100', $address->getStreetNumber());
    }

    public function testGetFullStreet()
    {
        $xml = '<AA><N>Praha</N><NU>Dlouhá</NU><CD>12</CD><CO>3</CO></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('Dlouhá 12/3', $address->getStreet());
    }

    public function testGetCountryAndZIP()
    {
        $xml = '<AA><NS>Česká republika</NS><KS>203</KS><PSC>12345</PSC></AA>';
        $address = new AresAddress($this->createAddressData($xml));
        $this->assertEquals('Česká republika', $address->getCountry());
        $this->assertEquals('203', $address->getCountryID());
        $this->assertEquals('12345', $address->getZIP());
    }
}
