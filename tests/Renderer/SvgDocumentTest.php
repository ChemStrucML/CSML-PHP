<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Renderer;

use ChemStrucML\Csml\Renderer\SvgDocument;
use PHPUnit\Framework\TestCase;

final class SvgDocumentTest extends TestCase
{
    public function testCreatesValidSvg(): void
    {
        $svg = new SvgDocument();
        $svg->setViewBox(0, 0, 100, 100);

        $output = $svg->toString();

        self::assertStringContainsString('<svg', $output);
        self::assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $output);
        self::assertStringContainsString('viewBox="0.00 0.00 100.00 100.00"', $output);
    }

    public function testAddsLine(): void
    {
        $svg = new SvgDocument();
        $svg->setViewBox(0, 0, 100, 100);
        $svg->line(10, 20, 30, 40, ['stroke' => 'black']);

        $output = $svg->toString();

        self::assertStringContainsString('<line', $output);
        self::assertStringContainsString('x1="10.00"', $output);
        self::assertStringContainsString('stroke="black"', $output);
    }

    public function testAddsCircle(): void
    {
        $svg = new SvgDocument();
        $svg->setViewBox(0, 0, 100, 100);
        $svg->circle(50, 50, 25, ['fill' => 'red']);

        $output = $svg->toString();

        self::assertStringContainsString('<circle', $output);
        self::assertStringContainsString('cx="50.00"', $output);
        self::assertStringContainsString('r="25.00"', $output);
    }

    public function testAddsText(): void
    {
        $svg = new SvgDocument();
        $svg->setViewBox(0, 0, 100, 100);
        $svg->text('Hello', 50, 50);

        $output = $svg->toString();

        self::assertStringContainsString('<text', $output);
        self::assertStringContainsString('Hello', $output);
    }

    public function testAddsRect(): void
    {
        $svg = new SvgDocument();
        $svg->setViewBox(0, 0, 100, 100);
        $svg->rect(10, 20, 30, 40, ['fill' => 'blue']);

        $output = $svg->toString();

        self::assertStringContainsString('<rect', $output);
        self::assertStringContainsString('width="30.00"', $output);
    }

    public function testOutputIsValidXml(): void
    {
        $svg = new SvgDocument();
        $svg->setViewBox(0, 0, 200, 200);
        $svg->line(0, 0, 100, 100, ['stroke' => '#000']);
        $svg->circle(50, 50, 10);
        $svg->text('Test', 50, 50);

        $output = $svg->toString();

        $dom = new \DOMDocument();
        $result = $dom->loadXML($output);
        self::assertTrue($result, 'Output should be valid XML');
    }
}
