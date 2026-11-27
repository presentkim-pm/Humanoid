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

use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use function is_numeric;
use function strcasecmp;

final class Utils{
    private function __construct(){
    }

    /** @param string[] $strs */
    public static function in_arrayi(string $str, array $strs) : bool{
        foreach($strs as $value){
            if(strcasecmp($str, $value) === 0){
                return true;
            }
        }
        return false;
    }

    /**
     * Makes the replacement pairs of the translation parameters : [a, b] => ["{%0}" => a, "{%1}" => b]
     *
     * @param array<int|string, string|int|float> $list
     *
     * @return array<string, string>
     */
    public static function listToPairs(array $list) : array{
        $pairs = [];
        $i = 0;
        foreach($list as $value){
            $pairs["{%" . $i++ . "}"] = (string) $value;
        }
        return $pairs;
    }

    /**
     * Converts a numeric string to an int.
     * A non-numeric string gives $default (or null if there is no default).
     *
     * The filter receives the number and decides the result :
     *  - a falsy value rejects it (null is returned)
     *  - -1 replaces it with $default
     *  - any other truthy value accepts it
     *
     * @phpstan-param (\Closure(int) : (bool|int))|null $filter
     */
    public static function toInt(string $str, ?int $default = null, ?\Closure $filter = null) : ?int{
        if(is_numeric($str)){
            $i = (int) $str;
        }elseif($default !== null){
            $i = $default;
        }else{
            return null;
        }
        if($filter === null){
            return $i;
        }

        $result = $filter($i);
        if($result === -1){
            return $default;
        }
        return $result ? $i : null;
    }

    /** Parses an item name such as `diamond_sword` or `minecraft:diamond_sword`. Returns null for an unknown item. */
    public static function parseItem(string $input) : ?Item{
        $item = StringToItemParser::getInstance()->parse($input);
        return $item === null || $item->isNull() ? null : $item;
    }
}
