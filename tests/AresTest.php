<?php

namespace Vlada\AresApi\Tests;

use PHPUnit\Framework\TestCase;
use Vlada\AresApi\Ares;
use Vlada\AresApi\AresNotFoundException;
use Vlada\AresApi\InvalidIcoException;

class AresTest extends TestCase
{
    public function testVerifyValidIco()
    {
        // Seznam.cz IČO
        $this->assertTrue(Ares::verify('25596641'));
    }

    public function testVerifyInvalidFormat()
    {
        $this->assertFalse(Ares::verify('123'));
        $this->assertFalse(Ares::verify('abcdefgh'));
    }

    public function testVerifyInvalidChecksum()
    {
        // 12345678 checksum would be 9, but last digit is 8
        $this->assertFalse(Ares::verify('12345678'));
    }

    public function testGetRecordSuccess()
    {
        $ico = '25596641';
        $xmlContent = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<are:Ares_odpovedi xmlns:are="http://wwwinfo.mfcr.cz/ares/xml_doc/schemas/ares/ares_answer_basic/v_1.0.3" xmlns:D="http://wwwinfo.mfcr.cz/ares/xml_doc/schemas/ares/ares_datatypes/v_1.0.3">
<are:Odpoved>
<D:VBAS>
<D:ICO>{$ico}</D:ICO>
<D:DIC>CZ{$ico}</D:DIC>
<D:OF>Test Company</D:OF>
<D:AA>
<D:NS>Česká republika</D:NS>
<D:KS>203</D:KS>
<D:N>Praha</D:N>
<D:NCO>Staré Město</D:NCO>
<D:NU>Dlouhá</D:NU>
<D:CD>123</D:CD>
<D:CO>4</D:CO>
<D:PSC>11000</D:PSC>
</D:AA>
</D:VBAS>
</are:Odpoved>
</are:Ares_odpovedi>
XML;

        $ares = $this->getMockBuilder(Ares::class)
            ->setConstructorArgs([$ico])
            ->onlyMethods(['sendRequest'])
            ->getMock();

        $ares->method('sendRequest')->willReturn($xmlContent);

        $record = $ares->getRecord();

        $this->assertEquals($ico, $record->getICO());
        $this->assertEquals("CZ{$ico}", $record->getDIC());
        $this->assertEquals('Test Company', $record->getCompanyName());

        $address = $record->getAddress();
        $this->assertEquals('Praha - Staré Město', $address->getCity());
        $this->assertEquals('Dlouhá', $address->getStreetName());
        $this->assertEquals('123/4', $address->getStreetNumber());
        $this->assertEquals('11000', $address->getZIP());
    }

    public function testGetRecordNotFound()
    {
        $ico = '25596641';
        $returnedIco = '12345679'; // Different IČO in response
        $xmlContent = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<are:Ares_odpovedi xmlns:are="http://wwwinfo.mfcr.cz/ares/xml_doc/schemas/ares/ares_answer_basic/v_1.0.3" xmlns:D="http://wwwinfo.mfcr.cz/ares/xml_doc/schemas/ares/ares_datatypes/v_1.0.3">
<are:Odpoved>
<D:VBAS>
<D:ICO>{$returnedIco}</D:ICO>
</D:VBAS>
</are:Odpoved>
</are:Ares_odpovedi>
XML;

        $ares = $this->getMockBuilder(Ares::class)
            ->setConstructorArgs([$ico])
            ->onlyMethods(['sendRequest'])
            ->getMock();

        $ares->method('sendRequest')->willReturn($xmlContent);

        $this->expectException(AresNotFoundException::class);
        $ares->getRecord();
    }

    public function testGetRecordInvalidIco()
    {
        $this->expectException(InvalidIcoException::class);
        $ares = new Ares('123'); // Invalid format
        $ares->getRecord();
    }
}
