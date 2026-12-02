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

/** The locale files are read as text, only their keys are checked. */
final class LocaleFileTest extends TestCase{

    /** @return string[] */
    private static function keysOf(string $locale) : array{
        preg_match_all('/^([A-Za-z0-9._-]+) *=/m', file_get_contents(dirname(__DIR__) . "/resources/locale/$locale.ini"), $matches);
        return $matches[1];
    }

    public function testEveryLanguageHasTheSameKeys() : void{
        $eng = self::keysOf("eng");
        $kor = self::keysOf("kor");
        self::assertNotEmpty($eng);
        self::assertSame([], array_diff($eng, $kor), "missing in kor.ini");
        self::assertSame([], array_diff($kor, $eng), "missing in eng.ini");
        self::assertSame($eng, array_unique($eng), "duplicated keys");
    }

    public function testEveryUsedKeyIsDefined() : void{
        $defined = self::keysOf("eng");
        $used = [];
        foreach(glob(dirname(__DIR__) . "/src/{,*/,*/*/,*/*/*/}*.php", GLOB_BRACE) as $file){
            $code = file_get_contents($file);
            // translate("key"), sendMessage($player, "key"), succeed("key"), fail("key"), abort("key"), "act.hint.*"
            preg_match_all('/(?:translate|sendMessage|succeed|fail|abort)\((?:\$[A-Za-z>-]+, )?"([a-z][A-Za-z.]+)"/', $code, $matches);
            foreach($matches[1] as $key){
                $used[$key] = $file;
            }
            preg_match_all('/return "(act\.hint\.[a-z]+)";/', $code, $matches);
            foreach($matches[1] as $key){
                $used[$key] = $file;
            }
        }
        self::assertNotEmpty($used);
        foreach($used as $key => $file){
            self::assertContains($key, $defined, "$key (used in $file) is not defined in eng.ini");
        }
    }

    public function testCommandDefaultsAreDefined() : void{
        $defined = self::keysOf("eng");
        self::assertContains("commands.humanoid.description", $defined);
        foreach(["add", "set", "remove", "copy", "cancel", "list", "tp", "help"] as $name){
            self::assertMatchesRegularExpression("/^humanoid:\\R(?:.*\\R)*? {4}$name:/m", file_get_contents(dirname(__DIR__) . "/resources/command/eng.yml"));
        }
    }
}
