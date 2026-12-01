<?php

declare(strict_types=1);

namespace kim\present\humanoid\tests;

use kim\present\humanoid\util\GeometryUtils;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GeometryUtilsTest extends TestCase{

    /** @return iterable<string, array{string, list<string>}> */
    public static function geometryProvider() : iterable{
        yield "empty" => ["", []];
        yield "invalid json" => ["{", []];
        yield "not an object" => ["5", []];
        yield "legacy" => ['{"format_version":"1.8.0","geometry.a":{},"geometry.b:geometry.a":{}}', ["geometry.a", "geometry.b"]];
        yield "modern" => ['{"format_version":"1.12.0","minecraft:geometry":[{"description":{"identifier":"geometry.m"}},{"description":{}}]}', ["geometry.m"]];
        yield "none" => ['{}', []];
    }

    /** @param list<string> $expected */
    #[DataProvider('geometryProvider')]
    public function testGeometryIdentifiers(string $json, array $expected) : void{
        self::assertSame($expected, GeometryUtils::getIdentifiers($json));
    }

    public function testGeometryDefines() : void{
        self::assertTrue(GeometryUtils::defines('{"geometry.a":{}}', "geometry.a"));
        self::assertFalse(GeometryUtils::defines('{"geometry.a":{}}', "geometry.b"));
        self::assertFalse(GeometryUtils::defines("", "geometry.a"));
    }
}
