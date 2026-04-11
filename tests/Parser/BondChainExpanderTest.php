<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Parser;

use ChemStrucML\Csml\Exception\ParseException;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Parser\BondChainExpander;
use PHPUnit\Framework\TestCase;

final class BondChainExpanderTest extends TestCase
{
    private BondChainExpander $expander;

    protected function setUp(): void
    {
        $this->expander = new BondChainExpander();
    }

    public function testExpandsLinearChain(): void
    {
        $bonds = $this->expander->expand('C1 C2 C3 C4', BondOrder::Single);

        self::assertCount(3, $bonds);
        self::assertSame('C1', $bonds[0]->from);
        self::assertSame('C2', $bonds[0]->to);
        self::assertSame('C2', $bonds[1]->from);
        self::assertSame('C3', $bonds[1]->to);
        self::assertSame('C3', $bonds[2]->from);
        self::assertSame('C4', $bonds[2]->to);
    }

    public function testPreservesOrder(): void
    {
        $bonds = $this->expander->expand('C1 C2', BondOrder::Double);

        self::assertCount(1, $bonds);
        self::assertSame(BondOrder::Double, $bonds[0]->order);
    }

    public function testThrowsOnSingleAtom(): void
    {
        $this->expectException(ParseException::class);
        $this->expander->expand('C1', BondOrder::Single);
    }

    public function testHandlesExtraWhitespace(): void
    {
        $bonds = $this->expander->expand('  C1   C2   C3  ', BondOrder::Single);

        self::assertCount(2, $bonds);
    }

    public function testThrowsOnEmptyString(): void
    {
        $this->expectException(ParseException::class);
        $this->expander->expand('', BondOrder::Single);
    }

    public function testThrowsOnWhitespaceOnly(): void
    {
        $this->expectException(ParseException::class);
        $this->expander->expand('   ', BondOrder::Single);
    }
}
