<?php

/*
 *
 *  ____  _             _         _____
 * | __ )| |_   _  __ _(_)_ __   |_   _|__  __ _ _ __ ___
 * |  _ \| | | | |/ _` | | '_ \    | |/ _ \/ _` | '_ ` _ \
 * | |_) | | |_| | (_| | | | | |   | |  __/ (_| | | | | | |
 * |____/|_|\__,_|\__, |_|_| |_|   |_|\___|\__,_|_| |_| |_|
 *                |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  Blugin team
 * @link    https://github.com/Blugin
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */
declare(strict_types=1);

namespace kim\present\humanoid\command;

use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\enum\EnumFactory;
use pocketmine\player\Player;
use function array_slice;
use function array_unique;
use function array_values;
use function in_array;

/** The dynamic (soft) enums the clients complete: the geometry names and the emote ids that are known */
final class DynamicEnums{
    public const GEOMETRY = "humanoid.geometry";
    public const EMOTE = "humanoid.emote";
    public const EMOTE_OFF = "off";

    /** The geometries that every client has */
    private const BUILT_IN_GEOMETRIES = ["geometry.humanoid.custom", "geometry.humanoid.customSlim"];
    /** The emotes to remember, the oldest are forgotten first */
    private const MAX_EMOTES = 64;

    private readonly Enum $geometry;
    private readonly Enum $emote;

    /** @var list<string> the emote ids that the players played, the oldest first */
    private array $emotes = [];

    public function __construct(){
        $factory = EnumFactory::getInstance();
        $this->geometry = $factory->set(self::GEOMETRY, self::toValues(self::BUILT_IN_GEOMETRIES), true);
        $this->emote = $factory->set(self::EMOTE, self::toValues([self::EMOTE_OFF]), true);
    }

    public function getGeometry() : Enum{
        return $this->geometry;
    }

    public function getEmote() : Enum{
        return $this->emote;
    }

    /**
     * Adds the geometry names of the skins of the players to the built-in ones.
     *
     * @param Player[] $players the players that are online
     */
    public function updateGeometries(array $players) : void{
        $names = self::BUILT_IN_GEOMETRIES;
        foreach($players as $player){
            $name = $player->getSkin()->getGeometryName();
            if($name !== "" && !in_array($name, $names, true)){
                $names[] = $name;
            }
        }
        EnumFactory::getInstance()->set(self::GEOMETRY, self::toValues($names), true);
    }

    /** Remembers an emote that a player played, so that it can be completed */
    public function addEmote(string $emoteId) : void{
        if($emoteId === "" || in_array($emoteId, $this->emotes, true)){
            return;
        }
        $this->emotes[] = $emoteId;
        $this->emotes = array_values(array_slice($this->emotes, -self::MAX_EMOTES));
        EnumFactory::getInstance()->set(self::EMOTE, self::toValues([self::EMOTE_OFF, ...$this->emotes]), true);
    }

    /**
     * @param string[] $names
     *
     * @return array<string, string>
     */
    private static function toValues(array $names) : array{
        $values = [];
        foreach(array_unique($names) as $name){
            $values[$name] = $name;
        }
        return $values;
    }
}
