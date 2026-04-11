<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\Point;

final class BranchLayoutStrategy
{
    /**
     * Find the best angle for a branch, avoiding existing bond angles.
     *
     * @param list<float> $occupiedAngles
     */
    public function findBranchAngle(array $occupiedAngles): float
    {
        if ($occupiedAngles === []) {
            return -M_PI / 2; // Default: go up
        }

        // Sort occupied angles
        sort($occupiedAngles);

        // Find the largest gap between occupied angles
        $bestGap = 0.0;
        $bestAngle = 0.0;
        $count = count($occupiedAngles);

        for ($i = 0; $i < $count; $i++) {
            $next = ($i + 1) % $count;
            $gap = $occupiedAngles[$next] - $occupiedAngles[$i];
            if ($next === 0) {
                $gap += 2 * M_PI;
            }
            if ($gap > $bestGap) {
                $bestGap = $gap;
                $bestAngle = $occupiedAngles[$i] + $gap / 2;
            }
        }

        return $bestAngle;
    }

    public function placeBranch(Point $from, float $angle, float $bondLength): Point
    {
        return GeometryUtil::pointAtAngle($from, $angle, $bondLength);
    }
}
