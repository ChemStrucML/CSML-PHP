<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Layout;

use ChemStrucML\Csml\Layout\BranchLayoutStrategy;
use ChemStrucML\Csml\Layout\ChainLayoutStrategy;
use ChemStrucML\Csml\Layout\ChainTraversalStrategy;
use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Layout\LayoutContext;
use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Molecule;
use PHPUnit\Framework\TestCase;

final class ChainTraversalStrategyTest extends TestCase
{
    private const float BOND_LENGTH = 30.0;

    private ChainTraversalStrategy $strategy;

    protected function setUp(): void
    {
        $this->strategy = new ChainTraversalStrategy(
            new ChainLayoutStrategy(),
            new BranchLayoutStrategy(),
        );
    }

    public function testPlacesLinearChain(): void
    {
        $molecule = new Molecule(id: 'hexane');
        for ($i = 1; $i <= 6; $i++) {
            $molecule->addAtom(new Atom(id: 'C' . $i, element: 'C'));
        }
        for ($i = 1; $i < 6; $i++) {
            $molecule->addBond(new Bond(from: 'C' . $i, to: 'C' . ($i + 1), order: BondOrder::Single));
        }

        $context = new LayoutContext(bondLength: self::BOND_LENGTH);
        $this->strategy->traverse($molecule, $context);

        for ($i = 1; $i <= 6; $i++) {
            self::assertNotNull($context->getPosition('C' . $i));
        }
        for ($i = 1; $i < 6; $i++) {
            $from = $context->getPosition('C' . $i);
            $to = $context->getPosition('C' . ($i + 1));
            self::assertNotNull($from);
            self::assertNotNull($to);
            $dist = GeometryUtil::distance($from, $to);
            self::assertEqualsWithDelta(self::BOND_LENGTH, $dist, 1e-6);
        }
    }

    public function testCarbonylBisectsImaginedChainAngle(): void
    {
        // CH3-CHO: C1-C2=O. C2 sits at a chain end with a double-bonded O.
        // The carbonyl should land at the bisector of the external angle formed
        // by the real C1-C2 bond and the imagined zigzag continuation past C2,
        // i.e., 120° from the C1 bond on the outside of the bend (matching what
        // a peak/valley carbon in a longer chain would render).
        $molecule = new Molecule(id: 'acetaldehyde');
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));
        $molecule->addAtom(new Atom(id: 'C2', element: 'C'));
        $molecule->addAtom(new Atom(id: 'O1', element: 'O'));
        $molecule->addBond(new Bond(from: 'C1', to: 'C2', order: BondOrder::Single));
        $molecule->addBond(new Bond(from: 'C2', to: 'O1', order: BondOrder::Double));

        $context = new LayoutContext(bondLength: self::BOND_LENGTH);
        $this->strategy->traverse($molecule, $context);

        $c1 = $context->getPosition('C1');
        $c2 = $context->getPosition('C2');
        $o1 = $context->getPosition('O1');
        self::assertNotNull($c1);
        self::assertNotNull($c2);
        self::assertNotNull($o1);

        self::assertEqualsWithDelta(
            self::BOND_LENGTH,
            GeometryUtil::distance($c2, $o1),
            1e-6,
            'C=O bond length should match config',
        );

        // Angle between the C2→C1 bond and the C2→O bond should be 2π/3 (120°),
        // matching the trigonal-planar geometry of an sp2 carbonyl carbon.
        $chainAngle = GeometryUtil::angleBetween($c2, $c1);
        $doubleBondAngle = GeometryUtil::angleBetween($c2, $o1);
        $diff = abs(fmod($chainAngle - $doubleBondAngle + 3 * M_PI, 2 * M_PI) - M_PI);
        self::assertEqualsWithDelta(
            2 * M_PI / 3,
            $diff,
            1e-6,
            'C=O should be 120° from the C-C bond (bisector of external angle)',
        );
    }

    public function testDisconnectedFragmentStillPlaced(): void
    {
        $molecule = new Molecule(id: 'frag');
        $molecule->addAtom(new Atom(id: 'C1', element: 'C'));
        $molecule->addAtom(new Atom(id: 'C2', element: 'C'));
        $molecule->addAtom(new Atom(id: 'X1', element: 'C'));

        $molecule->addBond(new Bond(from: 'C1', to: 'C2', order: BondOrder::Single));
        // X1 intentionally has no bonds

        $context = new LayoutContext(bondLength: self::BOND_LENGTH);
        $this->strategy->traverse($molecule, $context);

        self::assertNotNull($context->getPosition('X1'));
    }
}
