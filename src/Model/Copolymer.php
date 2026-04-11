<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

use ChemStrucML\Csml\Model\Enum\CopolymerPattern;

final readonly class Copolymer
{
    /**
     * @param list<string> $unitRefs
     */
    public function __construct(
        public CopolymerPattern $pattern,
        public array $unitRefs = [],
        public ?string $ratio = null,
    ) {
    }
}
