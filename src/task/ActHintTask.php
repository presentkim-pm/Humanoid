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

namespace kim\present\humanoid\task;

use kim\present\humanoid\act\PlayerAct;
use pocketmine\scheduler\Task;

/** Repeats the hint of the acts that wait for a touch, and cancels the acts that waited too long */
final class ActHintTask extends Task{
    /** @param int $timeout seconds before an act is cancelled, 0 to wait forever */
    public function __construct(private readonly int $timeout){}

    public function onRun() : void{
        foreach(PlayerAct::getActs() as $act){
            if(!$act->getPlayer()->isConnected()){
                $act->cancel();
            }elseif($act->isExpired($this->timeout)){
                $act->abort("act.cancel.timeout");
            }else{
                $act->sendHint();
            }
        }
    }
}
