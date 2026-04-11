<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

use ChemStrucML\Csml\Model\Enum\BondOrder;

final readonly class Attachment
{
    public function __construct(
        public string $anchor,
        public string $to,
        public BondOrder $bondOrder = BondOrder::Single,
    ) {
    }
}
