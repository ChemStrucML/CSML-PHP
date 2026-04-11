<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

use ChemStrucML\Csml\Model\Enum\BondOrder;

final readonly class Connector
{
    public function __construct(
        public string $head,
        public string $tail,
        public BondOrder $bondOrder = BondOrder::Single,
    ) {
    }
}
