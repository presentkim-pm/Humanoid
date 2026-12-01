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

namespace kim\present\humanoid\command\subcommands;

use kim\present\humanoid\command\PoolCommand;
use kim\present\humanoid\command\SubCommand;
use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Utils;
use pocketmine\command\CommandSender;

/** Shows the humanoids of the loaded worlds, with the ids that `tp` takes */
class ListSubCommand extends SubCommand{
    private const PER_PAGE = 8;

    public function __construct(PoolCommand $owner){
        parent::__construct($owner, "list");
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        $humanoids = self::getHumanoids();
        if(count($humanoids) === 0){
            $sender->sendMessage(Plugin::$prefix . $this->translate("empty"));
            return true;
        }

        $maxPage = (int) ceil(count($humanoids) / self::PER_PAGE);
        $page = isset($args[0]) ? Utils::toInt($args[0], 1, static fn(int $i) : int => $i > 0 ? 1 : -1) ?? 1 : 1;
        $page = min($maxPage, $page);

        $sender->sendMessage(Plugin::$prefix . $this->translate("head", $page, $maxPage, count($humanoids)));
        foreach(array_slice($humanoids, ($page - 1) * self::PER_PAGE, self::PER_PAGE) as $humanoid){
            $pos = $humanoid->getPosition();
            $sender->sendMessage($this->translate("item",
                $humanoid->getId(),
                $humanoid->getNameTag(),
                $pos->getWorld()->getFolderName(),
                $pos->getFloorX(),
                $pos->getFloorY(),
                $pos->getFloorZ()
            ));
        }
        return true;
    }

    /**
     * The humanoids of every loaded world, in the order of the ids
     *
     * @return Humanoid[]
     */
    public static function getHumanoids() : array{
        $humanoids = [];
        foreach(Plugin::getInstance()->getServer()->getWorldManager()->getWorlds() as $world){
            foreach($world->getEntities() as $entity){
                if($entity instanceof Humanoid){
                    $humanoids[$entity->getId()] = $entity;
                }
            }
        }
        ksort($humanoids);
        return array_values($humanoids);
    }
}
