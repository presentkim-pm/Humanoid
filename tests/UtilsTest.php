<?php

declare(strict_types=1);

namespace kim\present\humanoid\tests;

use kim\present\humanoid\util\GeometryUtils;
use kim\present\humanoid\util\Translation;
use kim\present\humanoid\util\Utils;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UtilsTest extends TestCase{

    public function testInArrayIgnoresCase() : void{
        self::assertTrue(Utils::in_arrayi("ABC", ["x", "abc"]));
        self::assertFalse(Utils::in_arrayi("abd", ["x", "abc"]));
        self::assertFalse(Utils::in_arrayi("a", []));
    }

    public function testListToPairs() : void{
        self::assertSame(["{%0}" => "a", "{%1}" => "2", "{%2}" => "1.5"], Utils::listToPairs(["a", 2, 1.5]));
        self::assertSame([], Utils::listToPairs([]));
    }

    /** @return iterable<string, array{string, ?int, ?\Closure, ?int}> */
    public static function toIntProvider() : iterable{
        yield "plain number" => ["12", null, null, 12];
        yield "not a number" => ["abc", null, null, null];
        yield "not a number with default" => ["abc", 7, null, 7];
        yield "accepted by the filter" => ["10", null, static fn(int $i) : bool => $i >= 10, 10];
        yield "rejected by the filter" => ["9", null, static fn(int $i) : bool => $i >= 10, null];
        yield "default for -1" => ["0", 1, static fn(int $i) : int => $i > 0 ? 1 : -1, 1];
        yield "kept for 1" => ["4", 1, static fn(int $i) : int => $i > 0 ? 1 : -1, 4];
        yield "-1 without a default" => ["0", null, static fn(int $i) : int => -1, null];
    }

    #[DataProvider('toIntProvider')]
    public function testToInt(string $str, ?int $default, ?\Closure $filter, ?int $expected) : void{
        self::assertSame($expected, Utils::toInt($str, $default, $filter));
    }

    public function testParseItem() : void{
        self::assertSame("Diamond Sword", Utils::parseItem("diamond_sword")?->getName());
        self::assertSame("Diamond Sword", Utils::parseItem("minecraft:diamond_sword")?->getName());
        self::assertNull(Utils::parseItem("not_an_item"));
        self::assertNull(Utils::parseItem("air"), "air is not an item to hold");
    }

    public function testTranslation() : void{
        Translation::load(["a" => "x {%0} y {%1}", "list" => ["one"], "b" => 5], true);
        Translation::load(["a" => "custom {%0}"]);

        self::assertSame("custom 3", Translation::translate("a", 3), "the language table wins");
        self::assertSame("one", Translation::translate("list"));
        self::assertSame(["one"], Translation::getArray("list"));
        self::assertNull(Translation::getArray("a"));
        self::assertSame("Undefined strId : zzz", Translation::translate("zzz"));
        self::assertSame("b is not string", Translation::translate("b"));

        Translation::load([]);
        self::assertSame("x 1 y 2", Translation::translate("a", 1, 2), "falls back to the default table");
        Translation::load([], true);
    }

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
