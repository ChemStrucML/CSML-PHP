<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Parser;

use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Ring;
use ChemStrucML\Csml\Parser\RingBondInferrer;
use PHPUnit\Framework\TestCase;

final class RingBondInferrerTest extends TestCase
{
    private RingBondInferrer $inferrer;

    protected function setUp(): void
    {
        $this->inferrer = new RingBondInferrer();
    }

    public function testInfersAromaticBondsForBenzene(): void
    {
        $ring = new Ring(
            id: 'benz',
            size: 6,
            aromatic: true,
            members: ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'],
        );

        $bonds = $this->inferrer->inferBonds($ring, []);

        self::assertCount(6, $bonds);
        self::assertSame(BondOrder::Aromatic, $bonds[0]->order);

        // Check ring closure (last to first)
        self::assertSame('C6', $bonds[5]->from);
        self::assertSame('C1', $bonds[5]->to);
    }

    public function testInfersSingleBondsForNonAromaticRing(): void
    {
        $ring = new Ring(
            id: 'cyclohexane',
            size: 6,
            aromatic: false,
            members: ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'],
        );

        $bonds = $this->inferrer->inferBonds($ring, []);

        self::assertCount(6, $bonds);
        self::assertSame(BondOrder::Single, $bonds[0]->order);
    }

    public function testSkipsExistingBonds(): void
    {
        $ring = new Ring(
            id: 'ring',
            size: 3,
            aromatic: false,
            members: ['A', 'B', 'C'],
        );

        $existingBonds = [
            new Bond(from: 'A', to: 'B', order: BondOrder::Double),
        ];

        $bonds = $this->inferrer->inferBonds($ring, $existingBonds);

        // Should only infer B-C and C-A, skipping A-B
        self::assertCount(2, $bonds);
        self::assertSame('B', $bonds[0]->from);
        self::assertSame('C', $bonds[0]->to);
    }
}
