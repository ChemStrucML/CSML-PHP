<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Tests\Integration;

use ChemStrucML\Csml\CsmlRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CsmlRendererTest extends TestCase
{
    private CsmlRenderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new CsmlRenderer();
    }

    public function testRendersBenzeneFromFile(): void
    {
        $svg = $this->renderer->renderFile(__DIR__ . '/../Fixtures/benzene.csml');

        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('<circle', $svg); // aromatic circle
        self::assertStringContainsString('<line', $svg); // bonds
    }

    public function testRendersHexanolFromFile(): void
    {
        $svg = $this->renderer->renderFile(__DIR__ . '/../Fixtures/hexanol.csml');

        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('<line', $svg);
        // Should contain O label
        self::assertStringContainsString('O', $svg);
    }

    public function testRendersNaphthaleneFromFile(): void
    {
        $svg = $this->renderer->renderFile(__DIR__ . '/../Fixtures/naphthalene.csml');

        self::assertStringContainsString('<svg', $svg);
        // Two aromatic rings = two circles
        self::assertGreaterThanOrEqual(2, substr_count($svg, '<circle'));
    }

    public function testRendersFromString(): void
    {
        $csml = <<<'XML'
        <csml version="0.1">
          <molecule id="water" name="Water">
            <atom id="O1" element="O" />
            <atom id="H1" element="H" />
            <atom id="H2" element="H" />
            <bond from="O1" to="H1" order="single" />
            <bond from="O1" to="H2" order="single" />
          </molecule>
        </csml>
        XML;

        $svg = $this->renderer->renderString($csml);

        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('O', $svg);
    }

    public function testParseThenRender(): void
    {
        $csml = <<<'XML'
        <csml version="0.1">
          <molecule id="ethanol" name="Ethanol">
            <atom id="C1" element="C" />
            <atom id="C2" element="C" />
            <atom id="O1" element="O" />
            <bond from="C1" to="C2" order="single" />
            <bond from="C2" to="O1" order="single" />
          </molecule>
        </csml>
        XML;

        $doc = $this->renderer->parse($csml);
        self::assertCount(1, $doc->molecules);

        $svg = $this->renderer->render($doc);
        self::assertStringContainsString('<svg', $svg);
    }

    public function testRendersNylon6FromFile(): void
    {
        $svg = $this->renderer->renderFile(__DIR__ . '/../Fixtures/nylon6.csml');

        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('<line', $svg);
        // Should contain nitrogen label
        self::assertStringContainsString('N', $svg);
        // Should contain bracket for repeat unit
        self::assertStringContainsString('<path', $svg);
    }

    public function testOutputIsValidSvgXml(): void
    {
        $svg = $this->renderer->renderFile(__DIR__ . '/../Fixtures/benzene.csml');

        $dom = new \DOMDocument();
        $loaded = $dom->loadXML($svg);
        self::assertTrue($loaded, 'SVG output should be valid XML');

        $root = $dom->documentElement;
        self::assertNotNull($root);
        self::assertSame('svg', $root->localName);
    }

    #[DataProvider('fixtureProvider')]
    public function testFixtureSnapshot(string $csmlPath, string $svgPath): void
    {
        $actual = $this->renderer->renderFile($csmlPath);
        $expected = (string) file_get_contents($svgPath);
        self::assertSame(
            str_replace("\r\n", "\n", $expected),
            str_replace("\r\n", "\n", $actual),
            sprintf('Rendered SVG for %s drifted from committed snapshot', basename($csmlPath)),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function fixtureProvider(): iterable
    {
        $fixturesDir = __DIR__ . '/../Fixtures';
        foreach (glob($fixturesDir . '/*.csml') ?: [] as $csmlPath) {
            $svgPath = preg_replace('/\.csml$/', '.svg', $csmlPath);
            if ($svgPath === null) {
                continue;
            }
            if (! file_exists($svgPath)) {
                continue;
            }
            yield basename($csmlPath) => [$csmlPath, $svgPath];
        }
    }
}
