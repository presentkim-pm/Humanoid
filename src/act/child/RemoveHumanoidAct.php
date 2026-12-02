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

namespace kim\present\humanoid\act\child;

use kim\present\humanoid\act\ClickHumanoidAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\event\PlayerClickHumanoidEvent;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\utils\closureform\BaseConfirmForm;
use pocketmine\player\Player;

/** Removes the touched humanoid for good, after the player confirmed it with a form */
class RemoveHumanoidAct extends PlayerAct implements ClickHumanoidAct{
    /** Whether the confirm form is open: the touches are ignored until it is answered */
    private bool $confirming = false;

    public function getHintId() : string{
        return "act.hint.remove";
    }

    public function onClickHumanoid(PlayerClickHumanoidEvent $event) : void{
        $event->cancel();
        if($this->confirming){
            return;
        }
        $this->confirming = true;

        $humanoid = $event->getHumanoid();
        $plugin = Plugin::getInstance();
        $text = fn(string $id, array $params = []) : string => $plugin->translate($id, $params, $this->player);
        // The act of the menu is not registered, so only a registered act can be cancelled while the form is open
        $registered = PlayerAct::getAct($this->player) === $this;

        $this->player->sendForm(BaseConfirmForm::create(
            $text("humanoid.remove.form.title"),
            $text("humanoid.remove.form.content", [$humanoid->getNameTag(), $humanoid->getId()]),
            $text("humanoid.remove.form.yes"),
            $text("humanoid.remove.form.no"),
            onConfirm: function(Player $player) use ($humanoid, $plugin, $registered) : void{
                $this->confirming = false;
                if($registered && PlayerAct::getAct($player) !== $this){
                    return; // cancelled while the form was open
                }
                if($humanoid->isClosed()){
                    $this->fail("humanoid.remove.gone");
                    return;
                }
                $humanoid->flagForDespawn();
                $plugin->sendMessage($player, "humanoid.remove.success");
                $plugin->getFeedback()->dispose($player);
                $this->cancel();
            },
            onCancel: function() : void{
                $this->confirming = false; // the act goes on, so another humanoid can be touched
            },
            dangerous: true
        ));
        $plugin->getFeedback()->warn($this->player);
    }
}
