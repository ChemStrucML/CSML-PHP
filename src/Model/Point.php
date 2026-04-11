<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Point
{
    public function __construct(
        public float $x,
        public float $y,
    ) {
    }

    public function distanceTo(self $other): float
    {
        return sqrt(($this->x - $other->x) ** 2 + ($this->y - $other->y) ** 2);
    }

    public function add(self $other): self
    {
        return new self($this->x + $other->x, $this->y + $other->y);
    }

    public function subtract(self $other): self
    {
        return new self($this->x - $other->x, $this->y - $other->y);
    }

    public function scale(float $factor): self
    {
        return new self($this->x * $factor, $this->y * $factor);
    }
}
