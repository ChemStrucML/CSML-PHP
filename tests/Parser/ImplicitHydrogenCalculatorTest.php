<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Parser;

use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Parser\ImplicitHydrogenCalculator;
use PHPUnit\Framework\TestCase;

final class ImplicitHydrogenCalculatorTest extends TestCase
{
    private ImplicitHydrogenCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new ImplicitHydrogenCalculator();
    }

    public function testMethaneCarbon(): void
    {
        $molecule = new Molecule(id: 'methane');
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));

        $this->calculator->calculate($molecule);

        self::assertSame(4, $molecule->atoms['C1']->implicitH);
    }

    public function testCarbonWithOneSingleBond(): void
    {
        $molecule = new Molecule(id: 'test');
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));
        $molecule->addAtom(new Atom(id: 'C2', element: 'C'));
        $molecule->addBond(new Bond(from: 'C1', to: 'C2', order: BondOrder::Single));

        $this->calculator->calculate($molecule);

        self::assertSame(3, $molecule->atoms['C1']->implicitH);
    }

    public function testCarbonWithDoubleBond(): void
    {
        $molecule = new Molecule(id: 'test');
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));
        $molecule->addAtom(new Atom(id: 'O1', element: 'O'));
        $molecule->addBond(new Bond(from: 'C1', to: 'O1', order: BondOrder::Double));

        $this->calculator->calculate($molecule);

        self::assertSame(2, $molecule->atoms['C1']->implicitH);
        self::assertSame(0, $molecule->atoms['O1']->implicitH);
    }

    public function testExplicitImplicitHNotOverridden(): void
    {
        $molecule = new Molecule(id: 'test');
        $molecule->addAtom(new Atom(id: 'C1', element: 'C', implicitH: 0));

        $this->calculator->calculate($molecule);

        self::assertSame(0, $molecule->atoms['C1']->implicitH);
    }

    public function testOxygenWithSingleBond(): void
    {
        $molecule = new Molecule(id: 'test');
        $molecule->addAtom(new Atom(id: 'O1', element: 'O'));
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));
        $molecule->addBond(new Bond(from: 'C1', to: 'O1', order: BondOrder::Single));

        $this->calculator->calculate($molecule);

        self::assertSame(1, $molecule->atoms['O1']->implicitH);
    }

    public function testNitrogenWithTwoBonds(): void
    {
        $molecule = new Molecule(id: 'test');
        $molecule->addAtom(new Atom(id: 'N1', element: 'N'));
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));
        $molecule->addAtom(new Atom(id: 'C2', element: 'C'));
        $molecule->addBond(new Bond(from: 'N1', to: 'C1', order: BondOrder::Single));
        $molecule->addBond(new Bond(from: 'N1', to: 'C2', order: BondOrder::Single));

        $this->calculator->calculate($molecule);

        self::assertSame(1, $molecule->atoms['N1']->implicitH);
    }
}
