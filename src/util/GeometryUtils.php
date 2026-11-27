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

use function explode;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function str_starts_with;
use const JSON_THROW_ON_ERROR;

final class GeometryUtils{
    private function __construct(){
    }

    /**
     * Lists the geometry identifiers that a geometry data (JSON) defines, for both the legacy format
     * (`geometry.name[:parent]` keys) and the modern format (`minecraft:geometry`).
     *
     * @return list<string> an empty list for data that is empty or not valid
     */
    public static function getIdentifiers(string $geometryData) : array{
        if($geometryData === ""){
            return [];
        }
        try{
            $data = json_decode($geometryData, true, 512, JSON_THROW_ON_ERROR);
        }catch(\JsonException){
            return [];
        }
        if(!is_array($data)){
            return [];
        }

        $identifiers = [];
        foreach($data as $key => $value){
            if($key === "minecraft:geometry" && is_array($value)){
                foreach($value as $geometry){
                    $identifier = $geometry["description"]["identifier"] ?? null;
                    if(is_string($identifier)){
                        $identifiers[] = $identifier;
                    }
                }
            }elseif(is_string($key) && str_starts_with($key, "geometry.")){
                $identifiers[] = explode(":", $key)[0];
            }
        }
        return $identifiers;
    }

    public static function defines(string $geometryData, string $geometryName) : bool{
        return in_array($geometryName, self::getIdentifiers($geometryData), true);
    }
}
