<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Group
{
    /**
     * @param array<string, Atom> $atoms
     * @param list<Bond>          $bonds
     * @param list<Anchor>        $anchors
     */
    public function __construct(
        public string $id,
        public array $atoms = [],
        public array $bonds = [],
        public array $anchors = [],
        public ?string $name = null,
    ) {
    }
}
