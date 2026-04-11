<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\Point;
use ChemStrucML\Csml\Model\Ring;

final class RingLayoutStrategy
{
    /**
     * @return array<string, Point> Atom ID => position
     */
    public function layout(Ring $ring, LayoutContext $context, ?Point $center = null, ?float $startAngle = null): array
    {
        $n = $ring->size;
        $radius = $context->bondLength / (2 * sin(M_PI / $n));
        $center ??= new Point(0.0, 0.0);

        // Start from top (-π/2) so first atom is at top, like chemical convention
        $startAngle ??= -M_PI / 2;

        $positions = [];
        for ($i = 0; $i < $n; $i++) {
            $angle = $startAngle + (2 * M_PI * $i / $n);
            $positions[$ring->members[$i]] = new Point(
                x: $center->x + $radius * cos($angle),
                y: $center->y + $radius * sin($angle),
            );
        }

        return $positions;
    }
}
