<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final class Molecule
{
    /** @var array<string, Atom> */
    public array $atoms = [];

    /** @var list<Bond> */
    public array $bonds = [];

    /** @var array<string, Ring> */
    public array $rings = [];

    /** @var list<FusedRing> */
    public array $fusedRings = [];

    /** @var array<string, Group> */
    public array $groups = [];

    /** @var list<GroupRef> */
    public array $groupRefs = [];

    /** @var list<RepeatUnit> */
    public array $repeatUnits = [];

    /** @var list<Branch> */
    public array $branches = [];

    /** @var list<Copolymer> */
    public array $copolymers = [];

    public function __construct(
        public readonly string $id,
        public readonly ?string $name = null,
    ) {
    }

    public function addAtom(Atom $atom): void
    {
        $this->atoms[$atom->id] = $atom;
    }

    public function addBond(Bond $bond): void
    {
        $this->bonds[] = $bond;
    }

    public function addRing(Ring $ring): void
    {
        $this->rings[$ring->id] = $ring;
    }

    public function addFusedRing(FusedRing $fusedRing): void
    {
        $this->fusedRings[] = $fusedRing;
    }

    public function addGroup(Group $group): void
    {
        $this->groups[$group->id] = $group;
    }

    public function addGroupRef(GroupRef $groupRef): void
    {
        $this->groupRefs[] = $groupRef;
    }

    public function addRepeatUnit(RepeatUnit $repeatUnit): void
    {
        $this->repeatUnits[] = $repeatUnit;
    }

    public function addBranch(Branch $branch): void
    {
        $this->branches[] = $branch;
    }

    public function addCopolymer(Copolymer $copolymer): void
    {
        $this->copolymers[] = $copolymer;
    }

    public function getAtom(string $id): ?Atom
    {
        return $this->atoms[$id] ?? null;
    }

    /**
     * @return list<Bond>
     */
    public function getBondsForAtom(string $atomId): array
    {
        $result = [];
        foreach ($this->bonds as $bond) {
            if ($bond->from === $atomId || $bond->to === $atomId) {
                $result[] = $bond;
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    public function getNeighbors(string $atomId): array
    {
        $neighbors = [];
        foreach ($this->bonds as $bond) {
            if ($bond->from === $atomId) {
                $neighbors[] = $bond->to;
            } elseif ($bond->to === $atomId) {
                $neighbors[] = $bond->from;
            }
        }

        return $neighbors;
    }

    public function bondCount(string $atomId): int
    {
        $count = 0;
        foreach ($this->bonds as $bond) {
            if ($bond->from === $atomId || $bond->to === $atomId) {
                $count += $bond->order->lineCount();
            }
        }

        return $count;
    }
}
