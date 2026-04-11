<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Layout;

use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Model\Point;
use PHPUnit\Framework\TestCase;

final class GeometryUtilTest extends TestCase
{
    public function testPointAtAngle(): void
    {
        $origin = new Point(0.0, 0.0);
        $result = GeometryUtil::pointAtAngle($origin, 0.0, 1.0);

        self::assertEqualsWithDelta(1.0, $result->x, 1e-10);
        self::assertEqualsWithDelta(0.0, $result->y, 1e-10);
    }

    public function testPointAtAngle90Degrees(): void
    {
        $origin = new Point(0.0, 0.0);
        $result = GeometryUtil::pointAtAngle($origin, M_PI / 2, 1.0);

        self::assertEqualsWithDelta(0.0, $result->x, 1e-10);
        self::assertEqualsWithDelta(1.0, $result->y, 1e-10);
    }

    public function testAngleBetween(): void
    {
        $from = new Point(0.0, 0.0);
        $to = new Point(1.0, 0.0);

        self::assertEqualsWithDelta(0.0, GeometryUtil::angleBetween($from, $to), 1e-10);
    }

    public function testAngleBetweenVertical(): void
    {
        $from = new Point(0.0, 0.0);
        $to = new Point(0.0, 1.0);

        self::assertEqualsWithDelta(M_PI / 2, GeometryUtil::angleBetween($from, $to), 1e-10);
    }

    public function testDistance(): void
    {
        $a = new Point(0.0, 0.0);
        $b = new Point(3.0, 4.0);

        self::assertEqualsWithDelta(5.0, GeometryUtil::distance($a, $b), 1e-10);
    }

    public function testMidpoint(): void
    {
        $a = new Point(0.0, 0.0);
        $b = new Point(4.0, 6.0);

        $mid = GeometryUtil::midpoint($a, $b);
        self::assertEqualsWithDelta(2.0, $mid->x, 1e-10);
        self::assertEqualsWithDelta(3.0, $mid->y, 1e-10);
    }

    public function testRotatePoint(): void
    {
        $point = new Point(1.0, 0.0);
        $center = new Point(0.0, 0.0);

        $rotated = GeometryUtil::rotatePoint($point, $center, M_PI / 2);

        self::assertEqualsWithDelta(0.0, $rotated->x, 1e-10);
        self::assertEqualsWithDelta(1.0, $rotated->y, 1e-10);
    }

    public function testNormalVector(): void
    {
        $a = new Point(0.0, 0.0);
        $b = new Point(1.0, 0.0);

        $normal = GeometryUtil::normalVector($a, $b);

        self::assertEqualsWithDelta(0.0, $normal->x, 1e-10);
        self::assertEqualsWithDelta(1.0, $normal->y, 1e-10);
    }

    public function testCentroid(): void
    {
        $centroid = GeometryUtil::centroid(
            new Point(0.0, 0.0),
            new Point(2.0, 0.0),
            new Point(1.0, 2.0),
        );

        self::assertEqualsWithDelta(1.0, $centroid->x, 1e-10);
        self::assertEqualsWithDelta(2.0 / 3, $centroid->y, 1e-10);
    }
}
