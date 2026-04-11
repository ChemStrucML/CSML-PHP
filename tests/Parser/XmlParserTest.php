<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Parser;

use ChemStrucML\Csml\Exception\ParseException;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Parser\XmlParser;
use PHPUnit\Framework\TestCase;

final class XmlParserTest extends TestCase
{
    private XmlParser $parser;

    protected function setUp(): void
    {
        $this->parser = new XmlParser();
    }

    public function testParsesMinimalCsml(): void
    {
        $doc = $this->parser->parseString('<csml version="0.1"><molecule id="test"></molecule></csml>');

        self::assertSame('0.1', $doc->version);
        self::assertCount(1, $doc->molecules);
        self::assertSame('test', $doc->molecules[0]->id);
    }

    public function testParsesMeta(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <meta>
            <author>Test Author</author>
            <description>A test</description>
          </meta>
          <molecule id="m1"></molecule>
        </csml>
        XML;

        $doc = $this->parser->parseString($xml);

        self::assertNotNull($doc->meta);
        self::assertSame('Test Author', $doc->meta->author);
        self::assertSame('A test', $doc->meta->description);
    }

    public function testParsesAtoms(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <atom id="C1" element="C" />
            <atom id="O1" element="O" charge="-1" />
          </molecule>
        </csml>
        XML;

        $doc = $this->parser->parseString($xml);
        $mol = $doc->molecules[0];

        self::assertCount(2, $mol->atoms);
        self::assertSame('C', $mol->atoms['C1']->element);
        self::assertSame(-1, $mol->atoms['O1']->charge);
    }

    public function testParsesAtomList(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <atom-list element="C" prefix="C" from="1" to="6" />
          </molecule>
        </csml>
        XML;

        $doc = $this->parser->parseString($xml);
        $mol = $doc->molecules[0];

        self::assertCount(6, $mol->atoms);
        self::assertArrayHasKey('C1', $mol->atoms);
        self::assertArrayHasKey('C6', $mol->atoms);
    }

    public function testParsesBonds(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <atom id="C1" element="C" />
            <atom id="O1" element="O" />
            <bond from="C1" to="O1" order="double" />
          </molecule>
        </csml>
        XML;

        $doc = $this->parser->parseString($xml);
        $mol = $doc->molecules[0];

        self::assertCount(1, $mol->bonds);
        self::assertSame(BondOrder::Double, $mol->bonds[0]->order);
    }

    public function testParsesBondChain(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <atom-list element="C" prefix="C" from="1" to="4" />
            <bond-chain atoms="C1 C2 C3 C4" order="single" />
          </molecule>
        </csml>
        XML;

        $doc = $this->parser->parseString($xml);
        $mol = $doc->molecules[0];

        self::assertCount(3, $mol->bonds);
    }

    public function testParsesAromaticRing(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <atom-list element="C" prefix="C" from="1" to="6" />
            <ring id="benz" size="6" aromatic="true">
              <member atom="C1" /><member atom="C2" /><member atom="C3" />
              <member atom="C4" /><member atom="C5" /><member atom="C6" />
            </ring>
          </molecule>
        </csml>
        XML;

        $doc = $this->parser->parseString($xml);
        $mol = $doc->molecules[0];

        self::assertCount(1, $mol->rings);
        self::assertTrue($mol->rings['benz']->aromatic);
        // 6 aromatic bonds should have been inferred
        self::assertCount(6, $mol->bonds);
        self::assertSame(BondOrder::Aromatic, $mol->bonds[0]->order);
    }

    public function testParsesRepeatUnit(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <repeat id="ru1" n="n" end-groups="open">
              <atom id="C1" element="C" />
              <atom id="C2" element="C" />
              <bond from="C1" to="C2" order="single" />
              <connector head="C1" tail="C2" bond-order="single" />
            </repeat>
          </molecule>
        </csml>
        XML;

        $doc = $this->parser->parseString($xml);
        $mol = $doc->molecules[0];

        self::assertCount(1, $mol->repeatUnits);
        self::assertSame('n', $mol->repeatUnits[0]->n);
        self::assertCount(1, $mol->repeatUnits[0]->connectors);
    }

    public function testParsesBenzeneFixture(): void
    {
        $doc = $this->parser->parseFile(__DIR__ . '/../Fixtures/benzene.csml');

        $mol = $doc->molecules[0];
        self::assertSame('benzene', $mol->id);
        self::assertCount(6, $mol->atoms);
        self::assertCount(6, $mol->bonds);
        self::assertCount(1, $mol->rings);
    }

    public function testParsesHexanolFixture(): void
    {
        $doc = $this->parser->parseFile(__DIR__ . '/../Fixtures/hexanol.csml');

        $mol = $doc->molecules[0];
        self::assertSame('1-hexanol', $mol->id);
        self::assertCount(7, $mol->atoms); // 6 C + 1 O
        self::assertCount(6, $mol->bonds); // 5 chain + 1 to O
    }

    public function testThrowsOnInvalidXml(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parseString('not xml');
    }

    public function testThrowsOnWrongRootElement(): void
    {
        $this->expectException(ParseException::class);
        $this->parser->parseString('<wrong />');
    }

    public function testThrowsOnAtomListMissingAttribute(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <atom-list element="C" from="1" to="3" />
          </molecule>
        </csml>
        XML;

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('atom-list requires prefix');
        $this->parser->parseString($xml);
    }

    public function testThrowsOnRingSizeMismatch(): void
    {
        $xml = <<<'XML'
        <csml version="0.1">
          <molecule id="m1">
            <atom-list element="C" prefix="C" from="1" to="5" />
            <ring id="r1" size="6" aromatic="false">
              <member atom="C1" /><member atom="C2" /><member atom="C3" />
              <member atom="C4" /><member atom="C5" />
            </ring>
          </molecule>
        </csml>
        XML;

        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('does not match member count');
        $this->parser->parseString($xml);
    }
}
