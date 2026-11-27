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

namespace kim\present\humanoid\act\child;

use kim\present\humanoid\act\InteractAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Translation;
use pocketmine\entity\Location;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\player\Player;

class AddHumanoidAct extends PlayerAct implements InteractAct{
    public function __construct(Player $player, private string $name){
        parent::__construct($player);
    }

    /** Spawns a humanoid on the touched block, holding the item in the player's hand */
    public function onInteract(PlayerInteractEvent $event) : void{
        $position = $event->getBlock()->getPosition();
        Humanoid::spawn(
            new Location($position->x + 0.5, $position->y + 1, $position->z + 0.5, $position->getWorld(), 0.0, 0.0),
            $this->player->getSkin(),
            $this->name,
            $this->player->getInventory()->getItemInHand()
        );
        $this->finish($event);
    }

    /** Spawns a humanoid at the player's position, looking the same way */
    public function onInteractAir(PlayerItemUseEvent $event) : void{
        Humanoid::spawn($this->player->getLocation(), $this->player->getSkin(), $this->name);
        $this->finish($event);
    }

    private function finish(PlayerInteractEvent|PlayerItemUseEvent $event) : void{
        $this->player->sendMessage(Plugin::$prefix . Translation::translate("humanoid-add@success"));
        $event->cancel();
        $this->cancel();
    }
}
