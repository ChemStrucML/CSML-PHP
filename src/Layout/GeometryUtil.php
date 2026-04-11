<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Layout;

use ChemStrucML\Csml\Model\Point;

final class GeometryUtil
{
    public static function pointAtAngle(Point $origin, float $angle, float $distance): Point
    {
        return new Point(
            x: $origin->x + $distance * cos($angle),
            y: $origin->y + $distance * sin($angle),
        );
    }

    public static function angleBetween(Point $from, Point $to): float
    {
        return atan2($to->y - $from->y, $to->x - $from->x);
    }

    public static function distance(Point $a, Point $b): float
    {
        return $a->distanceTo($b);
    }

    public static function midpoint(Point $a, Point $b): Point
    {
        return new Point(
            x: ($a->x + $b->x) / 2,
            y: ($a->y + $b->y) / 2,
        );
    }

    public static function rotatePoint(Point $point, Point $center, float $angle): Point
    {
        $cos = cos($angle);
        $sin = sin($angle);
        $dx = $point->x - $center->x;
        $dy = $point->y - $center->y;

        return new Point(
            x: $center->x + $dx * $cos - $dy * $sin,
            y: $center->y + $dx * $sin + $dy * $cos,
        );
    }

    /**
     * Returns a unit normal vector perpendicular to the line from A to B.
     */
    public static function normalVector(Point $a, Point $b): Point
    {
        $dx = $b->x - $a->x;
        $dy = $b->y - $a->y;
        $len = sqrt($dx * $dx + $dy * $dy);

        if ($len < 1e-10) {
            return new Point(0.0, 1.0);
        }

        return new Point(-$dy / $len, $dx / $len);
    }

    public static function centroid(Point ...$points): Point
    {
        $x = 0.0;
        $y = 0.0;
        $count = count($points);

        foreach ($points as $point) {
            $x += $point->x;
            $y += $point->y;
        }

        return new Point($x / $count, $y / $count);
    }
}
