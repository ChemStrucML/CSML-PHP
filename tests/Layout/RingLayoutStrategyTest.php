<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Layout;

use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Layout\LayoutContext;
use ChemStrucML\Csml\Layout\RingLayoutStrategy;
use ChemStrucML\Csml\Model\Ring;
use PHPUnit\Framework\TestCase;

final class RingLayoutStrategyTest extends TestCase
{
    public function testHexagonHasSixPositions(): void
    {
        $ring = new Ring(id: 'r1', size: 6, aromatic: true, members: ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']);
        $context = new LayoutContext(bondLength: 1.5);
        $strategy = new RingLayoutStrategy();

        $positions = $strategy->layout($ring, $context);

        self::assertCount(6, $positions);
    }

    public function testHexagonBondLengthsAreEqual(): void
    {
        $ring = new Ring(id: 'r1', size: 6, aromatic: true, members: ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']);
        $context = new LayoutContext(bondLength: 1.5);
        $strategy = new RingLayoutStrategy();

        $positions = $strategy->layout($ring, $context);
        $members = $ring->members;

        for ($i = 0; $i < 6; $i++) {
            $j = ($i + 1) % 6;
            $dist = GeometryUtil::distance($positions[$members[$i]], $positions[$members[$j]]);
            self::assertEqualsWithDelta(1.5, $dist, 0.01, "Bond $i-$j should be bondLength");
        }
    }

    public function testPentagonHasFivePositions(): void
    {
        $ring = new Ring(id: 'r1', size: 5, aromatic: false, members: ['C1', 'C2', 'C3', 'C4', 'C5']);
        $context = new LayoutContext(bondLength: 1.5);
        $strategy = new RingLayoutStrategy();

        $positions = $strategy->layout($ring, $context);

        self::assertCount(5, $positions);
    }

    public function testRingIsRegularPolygon(): void
    {
        $ring = new Ring(id: 'r1', size: 6, aromatic: true, members: ['C1', 'C2', 'C3', 'C4', 'C5', 'C6']);
        $context = new LayoutContext(bondLength: 1.5);
        $strategy = new RingLayoutStrategy();

        $positions = $strategy->layout($ring, $context);

        // All atoms should be equidistant from center
        $center = GeometryUtil::centroid(...array_values($positions));
        $distances = [];
        foreach ($positions as $pos) {
            $distances[] = GeometryUtil::distance($center, $pos);
        }

        $avgDist = array_sum($distances) / count($distances);
        foreach ($distances as $dist) {
            self::assertEqualsWithDelta($avgDist, $dist, 0.01);
        }
    }
}
