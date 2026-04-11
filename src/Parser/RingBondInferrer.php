<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Parser;

use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Ring;

final class RingBondInferrer
{
    /**
     * @param list<Bond> $existingBonds
     *
     * @return list<Bond>
     */
    public function inferBonds(Ring $ring, array $existingBonds): array
    {
        $bonds = [];
        $members = $ring->members;
        $count = count($members);
        $order = $ring->aromatic ? BondOrder::Aromatic : BondOrder::Single;

        for ($i = 0; $i < $count; $i++) {
            $from = $members[$i];
            $to = $members[($i + 1) % $count];

            if (! $this->bondExists($from, $to, $existingBonds)) {
                $bonds[] = new Bond(from: $from, to: $to, order: $order);
            }
        }

        return $bonds;
    }

    /**
     * @param list<Bond> $bonds
     */
    private function bondExists(string $from, string $to, array $bonds): bool
    {
        return array_any($bonds, fn ($bond): bool => ($bond->from === $from && $bond->to === $to)
            || ($bond->from === $to && $bond->to === $from));
    }
}
