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

namespace kim\present\humanoid\event;

use kim\present\humanoid\entity\Humanoid;
use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\event\player\PlayerEvent;
use pocketmine\player\Player;

/** Called when a player punches (left click) or interacts with (right click) a humanoid */
class PlayerClickHumanoidEvent extends PlayerEvent implements Cancellable{
    use CancellableTrait;

    /** Same values as the client's UseItemOnEntityTransactionData actions */
    public const LEFT_CLICK = 1;
    public const RIGHT_CLICK = 0;

    public function __construct(
        Player $player,
        protected Humanoid $humanoid,
        protected int $action = self::LEFT_CLICK
    ){
        $this->player = $player;
    }

    public function getHumanoid() : Humanoid{
        return $this->humanoid;
    }

    /** @return int one of PlayerClickHumanoidEvent::LEFT_CLICK, PlayerClickHumanoidEvent::RIGHT_CLICK */
    public function getAction() : int{
        return $this->action;
    }
}
