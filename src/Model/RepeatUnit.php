<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

use ChemStrucML\Csml\Model\Enum\EndGroupType;

final readonly class RepeatUnit
{
    /**
     * @param array<string, Atom> $atoms
     * @param list<Bond>          $bonds
     * @param list<Ring>          $rings
     * @param list<Connector>     $connectors
     * @param list<Cap>           $caps
     */
    public function __construct(
        public string $id,
        public string $n,
        public EndGroupType $endGroups = EndGroupType::Open,
        public array $atoms = [],
        public array $bonds = [],
        public array $rings = [],
        public array $connectors = [],
        public array $caps = [],
        public ?string $label = null,
    ) {
    }
}
