<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Layout;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Layout\LayoutEngine;
use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Ring;
use PHPUnit\Framework\TestCase;

final class LayoutEngineTest extends TestCase
{
    private const float TEST_BOND_LENGTH = 1.5;

    private LayoutEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new LayoutEngine(new RenderConfig(bondLength: self::TEST_BOND_LENGTH));
    }

    public function testLayoutsSimpleTwoAtomMolecule(): void
    {
        $molecule = new Molecule(id: 'ethane');
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));
        $molecule->addAtom(new Atom(id: 'C2', element: 'C'));
        $molecule->addBond(new Bond(from: 'C1', to: 'C2', order: BondOrder::Single));

        $this->engine->layout($molecule);

        self::assertNotNull($molecule->atoms['C1']->position);
        self::assertNotNull($molecule->atoms['C2']->position);

        $dist = GeometryUtil::distance(
            $molecule->atoms['C1']->position,
            $molecule->atoms['C2']->position,
        );
        self::assertEqualsWithDelta(self::TEST_BOND_LENGTH, $dist, 0.1);
    }

    public function testLayoutsBenzeneRing(): void
    {
        $molecule = new Molecule(id: 'benzene');
        for ($i = 1; $i <= 6; $i++) {
            $molecule->addAtom(new Atom(id: 'C' . $i, element: 'C'));
        }

        $ring = new Ring(id: 'benz', size: 6, aromatic: true, members: ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']);
        $molecule->addRing($ring);

        for ($i = 1; $i <= 6; $i++) {
            $from = 'C' . $i;
            $to = 'C' . ($i % 6 + 1);
            $molecule->addBond(new Bond(from: $from, to: $to, order: BondOrder::Aromatic));
        }

        $this->engine->layout($molecule);

        // All atoms should have positions
        foreach ($molecule->atoms as $atom) {
            self::assertNotNull($atom->position, "Atom {$atom->id} should have a position");
        }

        // Bond lengths should be approximately equal
        for ($i = 1; $i <= 6; $i++) {
            $fromPos = $molecule->atoms['C' . $i]->position;
            $toPos = $molecule->atoms['C' . ($i % 6 + 1)]->position;
            self::assertNotNull($fromPos);
            self::assertNotNull($toPos);
            $dist = GeometryUtil::distance($fromPos, $toPos);
            self::assertEqualsWithDelta(self::TEST_BOND_LENGTH, $dist, 0.1, "Ring bond $i should be approximately bondLength");
        }
    }

    public function testLayoutsLinearChain(): void
    {
        $molecule = new Molecule(id: 'butane');
        for ($i = 1; $i <= 4; $i++) {
            $molecule->addAtom(new Atom(id: 'C' . $i, element: 'C'));
        }
        for ($i = 1; $i < 4; $i++) {
            $molecule->addBond(new Bond(from: 'C' . $i, to: 'C' . ($i + 1), order: BondOrder::Single));
        }

        $this->engine->layout($molecule);

        foreach ($molecule->atoms as $atom) {
            self::assertNotNull($atom->position, "Atom {$atom->id} should have a position");
        }

        // No two atoms should overlap
        $atomIds = array_keys($molecule->atoms);
        $counter = count($atomIds);
        for ($i = 0; $i < $counter; $i++) {
            for ($j = $i + 1; $j < count($atomIds); $j++) {
                $fromPos = $molecule->atoms[$atomIds[$i]]->position;
                $toPos = $molecule->atoms[$atomIds[$j]]->position;
                self::assertNotNull($fromPos);
                self::assertNotNull($toPos);
                $dist = GeometryUtil::distance($fromPos, $toPos);
                self::assertGreaterThan(0.1, $dist, "Atoms {$atomIds[$i]} and {$atomIds[$j]} should not overlap");
            }
        }
    }

    public function testPreservesExplicitCoordinates(): void
    {
        $molecule = new Molecule(id: 'test');
        $atom = new Atom(id: 'C1', element: 'C');
        $atom->position = new \ChemStrucML\Csml\Model\Point(5.0, 3.0);
        $molecule->addAtom($atom);

        $this->engine->layout($molecule);

        $pos = $molecule->atoms['C1']->position;
        self::assertNotNull($pos);
        self::assertEqualsWithDelta(5.0, $pos->x, 1e-10);
        self::assertEqualsWithDelta(3.0, $pos->y, 1e-10);
    }
}
