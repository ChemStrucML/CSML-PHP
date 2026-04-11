<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\FusedRing;
use ChemStrucML\Csml\Model\Point;
use ChemStrucML\Csml\Model\Ring;

final class FusedRingLayoutStrategy
{
    /**
     * Layout a ring that shares atoms with an already-placed ring.
     *
     * @return array<string, Point>
     */
    public function layout(Ring $newRing, FusedRing $fusion, LayoutContext $context): array
    {
        $sharedPositions = [];
        foreach ($fusion->sharedAtoms as $atomId) {
            $pos = $context->getPosition($atomId);
            if ($pos instanceof \ChemStrucML\Csml\Model\Point) {
                $sharedPositions[$atomId] = $pos;
            }
        }

        if (count($sharedPositions) < 2) {
            // Fallback: layout as standalone ring
            return new RingLayoutStrategy()->layout($newRing, $context);
        }

        $sharedKeys = array_keys($sharedPositions);
        $p1 = $sharedPositions[$sharedKeys[0]];
        $p2 = $sharedPositions[$sharedKeys[1]];

        // Find the center of the shared edge
        $edgeMidpoint = GeometryUtil::midpoint($p1, $p2);

        // The new ring's center should be on the opposite side of the shared edge
        // from the existing ring's center.
        $n = $newRing->size;
        $radius = $context->bondLength / (2 * sin(M_PI / $n));

        // Direction perpendicular to shared edge
        $normal = GeometryUtil::normalVector($p1, $p2);

        // Determine which side the already-placed ring occupies by taking the
        // centroid of ALL placed atoms that are NOT part of the shared edge.
        // Using only the shared atoms would give a centroid equal to the edge
        // midpoint, making both candidate centres equidistant and causing the
        // wrong side to be chosen.
        $existingPositions = [];
        foreach ($context->getAllPositions() as $atomId => $pos) {
            if (!in_array($atomId, $sharedKeys, true)) {
                $existingPositions[] = $pos;
            }
        }
        $existingCenter = $existingPositions !== []
            ? GeometryUtil::centroid(...$existingPositions)
            : $edgeMidpoint;
        $testPoint1 = new Point(
            $edgeMidpoint->x + $normal->x * $radius,
            $edgeMidpoint->y + $normal->y * $radius,
        );
        $testPoint2 = new Point(
            $edgeMidpoint->x - $normal->x * $radius,
            $edgeMidpoint->y - $normal->y * $radius,
        );

        // Choose the center that is farther from existing placed atoms
        $center = (GeometryUtil::distance($testPoint1, $existingCenter)
            > GeometryUtil::distance($testPoint2, $existingCenter))
            ? $testPoint1 : $testPoint2;

        // Place unplaced members around the new center
        // First, find the angles of the shared atoms relative to the new center
        $sharedAngles = [];
        foreach ($sharedKeys as $key) {
            $sharedAngles[$key] = GeometryUtil::angleBetween($center, $sharedPositions[$key]);
        }

        // Find positions of shared atoms in the member list
        $memberPositions = array_flip($newRing->members);
        $sharedIdx0 = $memberPositions[$sharedKeys[0]];
        $sharedIdx1 = $memberPositions[$sharedKeys[1]];

        // Determine angular direction (CW or CCW)
        $angleStep = 2 * M_PI / $n;
        $startAngle = $sharedAngles[$sharedKeys[0]];

        // Check if we need to go CW or CCW
        $expectedAngle1 = $startAngle + $angleStep * ($sharedIdx1 - $sharedIdx0);
        $actualAngle1 = $sharedAngles[$sharedKeys[1]];

        $diff = fmod($actualAngle1 - $expectedAngle1 + 3 * M_PI, 2 * M_PI) - M_PI;
        $direction = abs($diff) < M_PI / 2 ? 1.0 : -1.0;

        $positions = [];
        for ($i = 0; $i < $n; $i++) {
            $memberId = $newRing->members[$i];
            if (isset($sharedPositions[$memberId])) {
                $positions[$memberId] = $sharedPositions[$memberId];

                continue;
            }

            $angle = $startAngle + $direction * $angleStep * ($i - $sharedIdx0);
            $positions[$memberId] = new Point(
                x: $center->x + $radius * cos($angle),
                y: $center->y + $radius * sin($angle),
            );
        }

        return $positions;
    }
}
