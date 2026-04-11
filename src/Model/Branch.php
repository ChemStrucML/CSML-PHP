<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Branch
{
    /**
     * @param array<string, Atom> $atoms
     * @param list<Bond>          $bonds
     */
    public function __construct(
        public string $from,
        public array $atoms = [],
        public array $bonds = [],
    ) {
    }
}
