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

namespace kim\present\humanoid\act;

use pocketmine\player\Player;
use function strtolower;

/** What a player is going to do with the next click (a player has one act at a time) */
abstract class PlayerAct{
    /** @var array<string, PlayerAct> */
    private static array $acts = [];

    public function __construct(
        protected Player $player
    ){
    }

    /** @return array<string, PlayerAct> */
    public static function getActs() : array{
        return self::$acts;
    }

    public static function getAct(Player $player) : ?PlayerAct{
        return self::$acts[self::keyOf($player)] ?? null;
    }

    public static function cancelAllAct() : void{
        self::$acts = [];
    }

    public static function cancelActOf(Player $player) : void{
        unset(self::$acts[self::keyOf($player)]);
    }

    public function register() : void{
        self::registerAct($this);
    }

    public static function registerAct(PlayerAct $act) : void{
        self::$acts[$act->getKey()] = $act;
    }

    public function getKey() : string{
        return self::keyOf($this->player);
    }

    public function cancel() : void{
        self::cancelAct($this);
    }

    public static function cancelAct(PlayerAct $act) : void{
        unset(self::$acts[$act->getKey()]);
    }

    private static function keyOf(Player $player) : string{
        return strtolower($player->getName());
    }
}
