<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\Point;

final class LayoutContext
{
    /** @var array<string, Point> */
    private array $placedAtoms = [];

    public function __construct(
        public readonly float $bondLength,
        public readonly float $bondAngle = 2.0943951023932, // 120 degrees in radians
    ) {
    }

    public function isPlaced(string $atomId): bool
    {
        return isset($this->placedAtoms[$atomId]);
    }

    public function place(string $atomId, Point $position): void
    {
        $this->placedAtoms[$atomId] = $position;
    }

    public function getPosition(string $atomId): ?Point
    {
        return $this->placedAtoms[$atomId] ?? null;
    }

    /**
     * @return array<string, Point>
     */
    public function getAllPositions(): array
    {
        return $this->placedAtoms;
    }
}
