<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Renderer;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Layout\LayoutEngine;
use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Point;
use ChemStrucML\Csml\Model\Ring;
use ChemStrucML\Csml\Renderer\SvgRenderer;
use PHPUnit\Framework\TestCase;

final class SvgRendererTest extends TestCase
{
    public function testRendersSimpleMolecule(): void
    {
        $molecule = new Molecule(id: 'test');

        $c1 = new Atom(id: 'C1', element: 'C');
        $c1->position = new Point(0.0, 0.0);
        $molecule->addAtom($c1);

        $o1 = new Atom(id: 'O1', element: 'O');
        $o1->position = new Point(1.5, 0.0);
        $molecule->addAtom($o1);

        $molecule->addBond(new Bond(from: 'C1', to: 'O1', order: BondOrder::Single));

        $renderer = new SvgRenderer();
        $svg = $renderer->renderMolecule($molecule);

        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('<line', $svg);
        // O should be rendered as a label (non-carbon atom)
        self::assertStringContainsString('O', $svg);
    }

    public function testRendersAromaticRingCircle(): void
    {
        $molecule = new Molecule(id: 'benzene');
        $engine = new LayoutEngine();

        for ($i = 1; $i <= 6; $i++) {
            $molecule->addAtom(new Atom(id: 'C' . $i, element: 'C'));
        }

        $ring = new Ring(id: 'benz', size: 6, aromatic: true, members: ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']);
        $molecule->addRing($ring);

        for ($i = 0; $i < 6; $i++) {
            $from = 'C' . ($i + 1);
            $to = $i === 5 ? 'C1' : 'C' . ($i + 2);
            $molecule->addBond(new Bond(from: $from, to: $to, order: BondOrder::Aromatic));
        }

        $engine->layout($molecule);

        $renderer = new SvgRenderer();
        $svg = $renderer->renderMolecule($molecule);

        // Should have an aromatic circle inside the ring
        self::assertStringContainsString('<circle', $svg);
    }

    public function testDoubleBondRendersTwoLines(): void
    {
        $molecule = new Molecule(id: 'test');

        $c1 = new Atom(id: 'C1', element: 'C');
        $c1->position = new Point(0.0, 0.0);
        $molecule->addAtom($c1);

        $o1 = new Atom(id: 'O1', element: 'O');
        $o1->position = new Point(1.5, 0.0);
        $molecule->addAtom($o1);

        $molecule->addBond(new Bond(from: 'C1', to: 'O1', order: BondOrder::Double));

        $renderer = new SvgRenderer();
        $svg = $renderer->renderMolecule($molecule);

        // Double bond should result in 2 line elements
        self::assertSame(2, substr_count($svg, '<line'));
    }

    public function testOutputIsValidXml(): void
    {
        $molecule = new Molecule(id: 'test');

        $c1 = new Atom(id: 'C1', element: 'C');
        $c1->position = new Point(0.0, 0.0);
        $molecule->addAtom($c1);

        $c2 = new Atom(id: 'C2', element: 'C');
        $c2->position = new Point(1.5, 0.0);
        $molecule->addAtom($c2);

        $molecule->addBond(new Bond(from: 'C1', to: 'C2', order: BondOrder::Single));

        $renderer = new SvgRenderer();
        $svg = $renderer->renderMolecule($molecule);

        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($svg), 'SVG output should be valid XML');
    }

    public function testCarbonAtomsNotLabeledInSkeletal(): void
    {
        $molecule = new Molecule(id: 'test');

        $c1 = new Atom(id: 'C1', element: 'C');
        $c1->position = new Point(0.0, 0.0);
        $molecule->addAtom($c1);

        $c2 = new Atom(id: 'C2', element: 'C');
        $c2->position = new Point(1.5, 0.0);
        $molecule->addAtom($c2);

        $molecule->addBond(new Bond(from: 'C1', to: 'C2', order: BondOrder::Single));

        $renderer = new SvgRenderer(new RenderConfig(showAllCarbons: false));
        $svg = $renderer->renderMolecule($molecule);

        // No text elements for carbon in skeletal mode
        self::assertStringNotContainsString('<text', $svg);
    }
}
