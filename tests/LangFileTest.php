<?php

declare(strict_types=1);

namespace kim\present\humanoid\tests;

use PHPUnit\Framework\TestCase;
use function array_diff;
use function array_unique;
use function dirname;
use function file_get_contents;
use function glob;
use function preg_match_all;

/** The language files are parsed without ext-yaml, only their keys are checked. */
final class LangFileTest extends TestCase{

    /** @return string[] */
    private static function keysOf(string $file) : array{
        preg_match_all('/^([A-Za-z0-9@_-]+):/m', file_get_contents(dirname(__DIR__) . "/resources/lang/$file.yml"), $matches);
        return $matches[1];
    }

    public function testEveryLanguageHasTheSameKeys() : void{
        $eng = self::keysOf("eng");
        $kor = self::keysOf("kor");
        self::assertNotEmpty($eng);
        self::assertSame([], array_diff($eng, $kor), "missing in kor.yml");
        self::assertSame([], array_diff($kor, $eng), "missing in eng.yml");
        self::assertSame($eng, array_unique($eng), "duplicated keys");
    }

    public function testEveryUsedKeyIsDefined() : void{
        $defined = self::keysOf("eng");
        $used = [];
        foreach(glob(dirname(__DIR__) . "/src/{,*/,*/*/,*/*/*/}*.php", GLOB_BRACE) as $file){
            $code = file_get_contents($file);
            // Translation::translate("key"), $this->translate("tag"), Translation::getArray("key")
            preg_match_all('/Translation::(?:translate|getArray)\("([^"$]+)"/', $code, $matches);
            foreach($matches[1] as $key){
                $used[$key] = $file;
            }
        }
        self::assertNotEmpty($used);
        foreach($used as $key => $file){
            self::assertContains($key, $defined, "$key (used in $file) is not defined in eng.yml");
        }
    }

    public function testSubCommandKeysAreDefined() : void{
        $defined = self::keysOf("eng");
        foreach(["add", "set", "remove", "copy", "cancel"] as $name){
            self::assertContains("command-humanoid-$name", $defined);
            self::assertContains("command-humanoid-$name@usage", $defined);
        }
        foreach(["list", "name", "rotation", "item", "armor", "skin", "cape", "geometry", "sneak", "position", "scale"] as $name){
            self::assertContains("command-humanoid-set-$name", $defined);
            self::assertContains("command-humanoid-set-$name@usage", $defined);
        }
    }
}
