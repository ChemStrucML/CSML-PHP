<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Parser;

use ChemStrucML\Csml\Exception\ParseException;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Enum\BondOrder;

final class BondChainExpander
{
    /**
     * @return list<Bond>
     */
    public function expand(string $atomList, BondOrder $order): array
    {
        $raw = preg_split('/\s+/', trim($atomList)) ?: [];
        $atomIds = array_values(array_filter($raw, static fn (string $s): bool => $s !== ''));
        if (count($atomIds) < 2) {
            throw new ParseException('bond-chain requires at least 2 atoms');
        }

        $bonds = [];
        for ($i = 0, $count = count($atomIds) - 1; $i < $count; $i++) {
            $bonds[] = new Bond(
                from: $atomIds[$i],
                to: $atomIds[$i + 1],
                order: $order,
            );
        }

        return $bonds;
    }
}
