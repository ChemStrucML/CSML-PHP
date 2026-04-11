<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Parser;

use ChemStrucML\Csml\Exception\ParseException;
use ChemStrucML\Csml\Parser\AtomListExpander;
use PHPUnit\Framework\TestCase;

final class AtomListExpanderTest extends TestCase
{
    private AtomListExpander $expander;

    protected function setUp(): void
    {
        $this->expander = new AtomListExpander();
    }

    public function testExpandsCarbonChain(): void
    {
        $atoms = $this->expander->expand('C', 'C', 1, 6);

        self::assertCount(6, $atoms);
        self::assertSame('C1', $atoms[0]->id);
        self::assertSame('C6', $atoms[5]->id);
        self::assertSame('C', $atoms[0]->element);
    }

    public function testExpandsSingleAtom(): void
    {
        $atoms = $this->expander->expand('O', 'O', 1, 1);

        self::assertCount(1, $atoms);
        self::assertSame('O1', $atoms[0]->id);
        self::assertSame('O', $atoms[0]->element);
    }

    public function testExpandsWithCustomPrefix(): void
    {
        $atoms = $this->expander->expand('C', 'M', 1, 4);

        self::assertCount(4, $atoms);
        self::assertSame('M1', $atoms[0]->id);
        self::assertSame('M4', $atoms[3]->id);
    }

    public function testAllAtomsHaveAutoImplicitH(): void
    {
        $atoms = $this->expander->expand('C', 'C', 1, 3);

        foreach ($atoms as $atom) {
            self::assertNull($atom->implicitH);
        }
    }

    public function testEmptyElementThrows(): void
    {
        $this->expectException(ParseException::class);
        $this->expander->expand('', 'C', 1, 3);
    }

    public function testEmptyPrefixThrows(): void
    {
        $this->expectException(ParseException::class);
        $this->expander->expand('C', '', 1, 3);
    }

    public function testNegativeFromThrows(): void
    {
        $this->expectException(ParseException::class);
        $this->expander->expand('C', 'C', -1, 3);
    }

    public function testFromGreaterThanToThrows(): void
    {
        $this->expectException(ParseException::class);
        $this->expander->expand('C', 'C', 5, 3);
    }
}
