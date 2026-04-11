<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class FusedRing
{
    /**
     * @param list<string> $ringIds
     * @param list<string> $sharedAtoms
     */
    public function __construct(
        public array $ringIds,
        public array $sharedAtoms,
    ) {
    }
}
