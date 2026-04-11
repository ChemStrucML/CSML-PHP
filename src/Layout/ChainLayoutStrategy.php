<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\Point;

final class ChainLayoutStrategy
{
    /**
     * Place the next atom in a zigzag chain pattern.
     *
     * @param list<float> $existingAngles Angles of existing bonds from this atom
     */
    public function placeNext(
        Point $fromPosition,
        LayoutContext $context,
        array $existingAngles = [],
        int $zigzagIndex = 0,
    ): Point {
        if ($existingAngles !== []) {
            // Place at the best available angle, away from existing bonds
            $incomingAngle = $existingAngles[0];
            $offset = ($zigzagIndex % 2 === 0) ? M_PI / 3 : -M_PI / 3;
            $angle = $incomingAngle + M_PI + $offset;
        } else {
            // First bond: go right with zigzag
            $baseAngle = ($zigzagIndex % 2 === 0) ? M_PI / 6 : -M_PI / 6;
            $angle = $baseAngle;
        }

        return GeometryUtil::pointAtAngle($fromPosition, $angle, $context->bondLength);
    }
}
