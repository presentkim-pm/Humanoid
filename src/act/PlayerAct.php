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

use kim\present\humanoid\Humanoid as Plugin;
use pocketmine\entity\Entity;
use pocketmine\player\Player;
use function strtolower;
use function time;

/** What a player is going to do with the next click (a player has one act at a time) */
abstract class PlayerAct{
    /** @var array<string, PlayerAct> */
    private static array $acts = [];

    private readonly int $createdAt;

    public function __construct(
        protected Player $player
    ){
        $this->createdAt = time();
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

    /** Registers the act as the act of its player, and shows the hint right away */
    public static function registerAct(PlayerAct $act) : void{
        self::$acts[$act->getKey()] = $act;
        $act->sendHint();
    }

    public function getKey() : string{
        return self::keyOf($this->player);
    }

    public function getPlayer() : Player{
        return $this->player;
    }

    /** The message id of the action bar hint that tells what to touch */
    public function getHintId() : string{
        return "act.hint.set";
    }

    /** Shows the hint on the action bar, in the language of the player */
    public function sendHint() : void{
        if($this->player->isConnected()){
            $this->player->sendActionBarMessage(Plugin::getInstance()->translate($this->getHintId(), [], $this->player));
        }
    }

    /** Whether the act waited for more than the timeout (seconds, 0 never expires) */
    public function isExpired(int $timeout) : bool{
        return $timeout > 0 && time() - $this->createdAt >= $timeout;
    }

    public function cancel() : void{
        self::cancelAct($this);
        if($this->player->isConnected()){
            $this->player->sendActionBarMessage(" "); // clears the hint
        }
    }

    /** Cancels the act and tells the player why, with an error sound */
    public function abort(string $messageId) : void{
        $this->cancel();
        $plugin = Plugin::getInstance();
        $plugin->sendMessage($this->player, $messageId);
        $plugin->getFeedback()->error($this->player);
    }

    public static function cancelAct(PlayerAct $act) : void{
        if((self::$acts[$act->getKey()] ?? null) === $act){
            unset(self::$acts[$act->getKey()]);
        }
    }

    /** Finishes the act with a message, a confirm sound and a sparkle on the touched humanoid */
    protected function succeed(string $messageId, ?Entity $target = null) : void{
        $plugin = Plugin::getInstance();
        $plugin->sendMessage($this->player, $messageId);
        $plugin->getFeedback()->confirm($this->player, $target);
        $this->cancel();
    }

    /** Finishes the act with a message and an error sound */
    protected function fail(string $messageId, string|int|float ...$params) : void{
        $plugin = Plugin::getInstance();
        $plugin->sendMessage($this->player, $messageId, $params);
        $plugin->getFeedback()->error($this->player);
        $this->cancel();
    }

    private static function keyOf(Player $player) : string{
        return strtolower($player->getName());
    }
}
