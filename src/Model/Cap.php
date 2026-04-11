<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Cap
{
    /**
     * @param list<Atom> $atoms
     * @param list<Bond> $bonds
     */
    public function __construct(
        public string $position,
        public array $atoms = [],
        public array $bonds = [],
    ) {
    }
}
