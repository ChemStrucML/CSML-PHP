<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\Point;
use ChemStrucML\Csml\Model\RepeatUnit;

final class RepeatUnitLayoutStrategy
{
    /**
     * @return array{head: Point, tail: Point}|null Bracket positions, or null if no connectors
     */
    public function getBracketPositions(RepeatUnit $repeatUnit, LayoutContext $context): ?array
    {
        if ($repeatUnit->connectors === []) {
            return null;
        }

        $connector = $repeatUnit->connectors[0];
        $headPos = $context->getPosition($connector->head);
        $tailPos = $context->getPosition($connector->tail);

        if (!$headPos instanceof \ChemStrucML\Csml\Model\Point || !$tailPos instanceof \ChemStrucML\Csml\Model\Point) {
            return null;
        }

        return ['head' => $headPos, 'tail' => $tailPos];
    }
}
