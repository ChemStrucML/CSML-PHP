<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Renderer\Internal;

use ChemStrucML\Csml\Model\Point;

final readonly class RepeatUnitEndpoint
{
    public function __construct(
        public Point $atom,
        public float $bracketX,
        public ?Point $continuation,
    ) {
    }
}
