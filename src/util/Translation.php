<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\humanoid\util;

use function array_rand;
use function is_array;
use function is_string;
use function strtr;
use function yaml_parse;

/** Static translation table loaded from `lang.yml`, with the bundled English file as the fallback. */
final class Translation{
    /** @var array<string, string|list<string>> */
    private static array $lang = [];
    /** @var array<string, string|list<string>> */
    private static array $default = [];
    private static ?\Logger $logger = null;

    private function __construct(){
    }

    public static function setLogger(?\Logger $logger) : void{
        self::$logger = $logger;
    }

    /** @param array<string, mixed> $table */
    public static function load(array $table, bool $default = false) : void{
        if($default){
            self::$default = $table;
        }else{
            self::$lang = $table;
        }
    }

    /** @throws \InvalidArgumentException if the contents are not a YAML map */
    public static function loadFromContents(string $contents, bool $default = false) : void{
        $table = yaml_parse($contents);
        if(!is_array($table)){
            throw new \InvalidArgumentException("Invalid translation data");
        }
        self::load($table, $default);
    }

    /** @param string|int|float ...$params */
    public static function translate(string $strId, string|int|float ...$params) : string{
        if(isset(self::$lang[$strId])){
            $value = self::$lang[$strId];
        }elseif(isset(self::$default[$strId])){
            self::$logger?->debug("get $strId from default");
            $value = self::$default[$strId];
        }else{
            self::$logger?->critical("get $strId failed");
            return "Undefined strId : $strId";
        }
        if(is_array($value)){
            $value = $value === [] ? "" : $value[array_rand($value)];
        }
        if(is_string($value)){
            return $params === [] ? $value : strtr($value, Utils::listToPairs($params));
        }
        return "$strId is not string";
    }

    /** @return string[]|null */
    public static function getArray(string $strId) : ?array{
        $value = self::$lang[$strId] ?? self::$default[$strId] ?? null;
        if($value === null){
            self::$logger?->critical("get $strId failed");
            return null;
        }
        return is_array($value) ? $value : null;
    }
}
