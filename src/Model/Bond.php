<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

use ChemStrucML\Csml\Model\Enum\BondDisplay;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Enum\BondStereo;

final readonly class Bond
{
    public function __construct(
        public string $from,
        public string $to,
        public BondOrder $order = BondOrder::Single,
        public ?BondStereo $stereo = null,
        public ?BondDisplay $display = null,
        public ?string $id = null,
    ) {
    }
}
