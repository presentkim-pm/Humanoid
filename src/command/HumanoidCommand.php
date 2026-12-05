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

use kim\present\humanoid\act\child\AddHumanoidAct;
use kim\present\humanoid\act\child\CopyHumanoidAct;
use kim\present\humanoid\act\child\RemoveHumanoidAct;
use kim\present\humanoid\act\child\SetHumanoidArmorAct;
use kim\present\humanoid\act\child\SetHumanoidCapeAct;
use kim\present\humanoid\act\child\SetHumanoidEmoteAct;
use kim\present\humanoid\act\child\SetHumanoidGeometryAct;
use kim\present\humanoid\act\child\SetHumanoidItemAct;
use kim\present\humanoid\act\child\SetHumanoidLookAct;
use kim\present\humanoid\act\child\SetHumanoidNameAct;
use kim\present\humanoid\act\child\SetHumanoidPositionAct;
use kim\present\humanoid\act\child\SetHumanoidRotationAct;
use kim\present\humanoid\act\child\SetHumanoidScaleAct;
use kim\present\humanoid\act\child\SetHumanoidSkinAct;
use kim\present\humanoid\act\child\ToggleHumanoidSneakAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\listener\PlayerEventListener;
use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\constraint\InGameConstraint;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\parameter\additions\ItemParameter;
use kim\present\lib\command\parameter\additions\WorldParameter;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use kim\present\lib\command\parameter\defaults\FloatParameter;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\parameter\defaults\PlayerParameter;
use kim\present\lib\command\parameter\defaults\StringParameter;
use kim\present\lib\command\parameter\defaults\TextParameter;
use kim\present\lib\command\parameter\defaults\Vector3Parameter;
use kim\present\lib\command\parameter\Parameter;
use pocketmine\command\CommandSender;
use pocketmine\item\Armor;
use pocketmine\item\Item;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;
use pocketmine\world\Position;
use pocketmine\world\World;
use Ramsey\Uuid\Uuid;
use function array_slice;
use function array_values;
use function ceil;
use function count;
use function implode;
use function ksort;
use function max;
use function min;
use function round;
use function strcasecmp;

/**
 * `/humanoid <add | set | remove | copy | cancel | list | tp>`
 *
 * Every subcommand is a {@link NamedOverload}, and every data of `set` has its own {@link SetDataOverload} with typed
 * parameters, so that the client completes all of them.
 */
final class HumanoidCommand{
    private const LIST_PER_PAGE = 8;
    private const DATA_LIST_PER_PAGE = 5;

    /** Translation keys of the names that the usage shows for the parameters that complete a list of names */
    private const GEOMETRY_DISPLAY_NAME = "commands.humanoid.parameter.geometry";
    private const EMOTE_DISPLAY_NAME = "commands.humanoid.parameter.emote";

    /** @var list<SetDataOverload> */
    private array $dataOverloads = [];

    private function __construct(
        private readonly Plugin $plugin,
        private readonly BaseCommand $command,
        private readonly DynamicEnums $enums
    ){}

    /** Adds the overloads to the command of the plugin */
    public static function setup(Plugin $plugin, DynamicEnums $enums) : BaseCommand{
        $command = $plugin->getBaseCommand("humanoid");
        $self = new self($plugin, $command, $enums);
        $self->addSubCommands();
        $self->addDataOverloads();
        $command->enableHelp();
        self::addChildPermissions();
        return $command;
    }

    /**
     * The permissions of the sub commands are children of `humanoid.cmd`, so that whoever has the permission of the
     * command can use every sub command like before. PocketMine no longer reads `children` from plugin.yml, so they are
     * added here.
     */
    private static function addChildPermissions() : void{
        $parent = PermissionManager::getInstance()->getPermission("humanoid.cmd");
        foreach(["add", "set", "remove", "copy", "cancel", "list", "tp"] as $child){
            $parent?->addChild("humanoid.cmd." . $child, true);
        }
    }

    private function addSubCommands() : void{
        // /humanoid add [name]
        $this->sub("add", true)
            ->addParameter(new TextParameter("name", true))
            ->setHandler(function(CommandSender $sender, array $args) : bool{
                if(!$sender instanceof Player){
                    return false;
                }
                $name = $args["name"] ?? $sender->getNameTag();
                PlayerAct::registerAct(new AddHumanoidAct($sender, (string) $name));
                $this->plugin->sendMessage($sender, "commands.humanoid.add.success");
                return true;
            });

        // /humanoid remove
        $this->sub("remove", true)->setHandler(function(CommandSender $sender) : bool{
            if(!$sender instanceof Player){
                return false;
            }
            PlayerAct::registerAct(new RemoveHumanoidAct($sender));
            $this->plugin->sendMessage($sender, "commands.humanoid.remove.success");
            return true;
        });

        // /humanoid copy
        $this->sub("copy", true)->setHandler(function(CommandSender $sender) : bool{
            if(!$sender instanceof Player){
                return false;
            }
            PlayerAct::registerAct(new CopyHumanoidAct($sender));
            $this->plugin->sendMessage($sender, "commands.humanoid.copy.success");
            return true;
        });

        // /humanoid cancel
        $this->sub("cancel", true)->setHandler(function(CommandSender $sender) : bool{
            if(!$sender instanceof Player){
                return false;
            }
            $act = PlayerAct::getAct($sender);
            if($act === null){
                $this->plugin->sendMessage($sender, "commands.humanoid.cancel.failure");
                $this->plugin->getFeedback()->error($sender);
            }else{
                $act->abort("commands.humanoid.cancel.success");
            }
            return true;
        });

        // /humanoid list [page]
        $this->sub("list", false)
            ->addParameter((new IntegerParameter("page", true))->setMin(1)->setDefault(1))
            ->setHandler($this->handleList(...));

        // /humanoid tp <id>
        $this->sub("tp", true)
            ->addParameter((new IntegerParameter("id"))->setMin(0))
            ->setHandler(function(CommandSender $sender, array $args) : bool{
                if(!$sender instanceof Player){
                    return false;
                }
                $id = (int) $args["id"];
                $humanoid = $this->plugin->getServer()->getWorldManager()->findEntity($id);
                if(!$humanoid instanceof Humanoid){
                    $this->plugin->sendMessage($sender, "commands.humanoid.tp.failure", [$id]);
                    return true;
                }
                $sender->teleport($humanoid->getLocation());
                $this->plugin->sendMessage($sender, "commands.humanoid.tp.success", [$humanoid->getNameTag()]);
                return true;
            });
    }

    private function addDataOverloads() : void{
        $geometry = $this->enums->getGeometry();
        $emote = $this->enums->getEmote();

        // /humanoid set list [page]
        $this->data("list", false, $this->handleDataList(...), (new IntegerParameter("page", true))->setMin(1)->setDefault(1));

        // /humanoid set name [name]
        $this->data("name", true, function(Player $sender, array $args) : void{
            PlayerAct::registerAct(new SetHumanoidNameAct($sender, (string) ($args["newName"] ?? "")));
        }, new TextParameter("newName", true));

        // /humanoid set rotation <yaw> <pitch>, or your own rotation
        $this->data("rotation", true, function(Player $sender, array $args) : void{
            PlayerAct::registerAct(new SetHumanoidRotationAct($sender, (float) $args["yaw"], (float) $args["pitch"]));
        }, new FloatParameter("yaw"), new FloatParameter("pitch"));
        $this->data("rotation", true, function(Player $sender) : void{
            PlayerAct::registerAct(new SetHumanoidRotationAct($sender));
        });

        // /humanoid set item [item]
        $this->data("item", true, function(Player $sender, array $args) : bool{
            $item = $this->itemOf($sender, $args["itemName"] ?? null);
            if($item === null){
                return false;
            }
            PlayerAct::registerAct(new SetHumanoidItemAct($sender, $item));
            return true;
        }, new ItemParameter("itemName", true));

        // /humanoid set armor [item]
        $this->data("armor", true, function(Player $sender, array $args) : bool{
            $item = $this->itemOf($sender, $args["itemName"] ?? null);
            if($item === null){
                return false;
            }
            if(!$item instanceof Armor){
                $this->plugin->sendMessage($sender, "commands.humanoid.set.armor.failure", [$item->getName()]);
                $this->plugin->getFeedback()->error($sender);
                return false;
            }
            PlayerAct::registerAct(new SetHumanoidArmorAct($sender, $item));
            return true;
        }, new ItemParameter("itemName", true));

        // /humanoid set skin [player]
        $this->data("skin", true, function(Player $sender, array $args) : void{
            $player = $args["player"] ?? $sender;
            PlayerAct::registerAct(new SetHumanoidSkinAct($sender, ($player instanceof Player ? $player : $sender)->getSkin()));
        }, (new PlayerParameter("player", true))->setExact(false));

        // /humanoid set cape [player]
        $this->data("cape", true, function(Player $sender, array $args) : void{
            $player = $args["player"] ?? $sender;
            PlayerAct::registerAct(new SetHumanoidCapeAct($sender, ($player instanceof Player ? $player : $sender)->getSkin()));
        }, (new PlayerParameter("player", true))->setExact(false));

        // /humanoid set geometry [geometry]
        $this->data("geometry", true, function(Player $sender, array $args) : void{
            $name = $args["geometryName"] ?? null;
            if($name === null || $name === "*"){
                // Takes the geometry of the sender, with its data (a custom geometry is not known by the client)
                $skin = $sender->getSkin();
                PlayerAct::registerAct(new SetHumanoidGeometryAct($sender, $skin->getGeometryName(), $skin->getGeometryData()));
            }else{
                PlayerAct::registerAct(new SetHumanoidGeometryAct($sender, (string) $name));
            }
        }, (new StringParameter("geometryName", true))->setEnum($geometry)->setDisplayName(self::GEOMETRY_DISPLAY_NAME));

        // /humanoid set sneak
        $this->data("sneak", true, function(Player $sender) : void{
            PlayerAct::registerAct(new ToggleHumanoidSneakAct($sender));
        });

        // /humanoid set position <x> <y> <z> [world], <player>, or your own position
        $this->data("position", true, function(Player $sender, array $args) : void{
            $vector = $args["coordinates"];
            $world = $args["world"] ?? $sender->getWorld();
            PlayerAct::registerAct(new SetHumanoidPositionAct(
                $sender,
                new Position($vector->x, $vector->y, $vector->z, $world instanceof World ? $world : $sender->getWorld())
            ));
        }, new Vector3Parameter("coordinates"), new WorldParameter("world", true));
        $this->data("position", true, function(Player $sender, array $args) : void{
            $player = $args["player"];
            PlayerAct::registerAct(new SetHumanoidPositionAct($sender, ($player instanceof Player ? $player : $sender)->getPosition()));
        }, (new PlayerParameter("player"))->setExact(false));
        $this->data("position", true, function(Player $sender) : void{
            PlayerAct::registerAct(new SetHumanoidPositionAct($sender, $sender->getPosition()));
        });

        // /humanoid set scale <percent>
        $this->data("scale", true, function(Player $sender, array $args) : void{
            PlayerAct::registerAct(new SetHumanoidScaleAct($sender, (int) $args["percent"]));
        }, (new IntegerParameter("percent"))->setMin(10));

        // /humanoid set look off, or [range]
        $this->data("look", true, function(Player $sender) : void{
            PlayerAct::registerAct(new SetHumanoidLookAct($sender, 0.0));
        }, new EnumParameter("off", false, new Enum("humanoid.off", [DynamicEnums::EMOTE_OFF => DynamicEnums::EMOTE_OFF])));
        $this->data("look", true, function(Player $sender, array $args) : void{
            PlayerAct::registerAct(new SetHumanoidLookAct($sender, (float) ($args["range"] ?? Humanoid::DEFAULT_LOOK_RANGE)));
        }, (new FloatParameter("range", true))->setMin(0));

        // /humanoid set emote [emote id | off] [interval seconds]
        $this->data("emote", true, function(Player $sender, array $args) : bool{
            $emoteId = $args["emoteId"] ?? null;
            if($emoteId === null || $emoteId === "*"){
                $emoteId = PlayerEventListener::getLastEmote($sender);
                if($emoteId === null){
                    $this->plugin->sendMessage($sender, "commands.humanoid.set.emote.noEmote");
                    $this->plugin->getFeedback()->error($sender);
                    return true;
                }
            }elseif(strcasecmp((string) $emoteId, DynamicEnums::EMOTE_OFF) === 0){
                $emoteId = "";
            }elseif(!Uuid::isValid((string) $emoteId)){
                $this->plugin->sendMessage($sender, "commands.humanoid.set.invalid", [(string) $emoteId]);
                $this->plugin->getFeedback()->error($sender);
                return true;
            }

            $seconds = $args["seconds"] ?? null;
            $interval = $seconds === null ? Humanoid::DEFAULT_EMOTE_INTERVAL : max(1, (int) round((float) $seconds * 20));
            PlayerAct::registerAct(new SetHumanoidEmoteAct($sender, (string) $emoteId, $interval));
            return true;
        }, (new StringParameter("emoteId", true))->setEnum($emote)->setDisplayName(self::EMOTE_DISPLAY_NAME), (new FloatParameter("seconds", true))->setMin(0.05));
    }

    /**
     * Adds a subcommand
     *
     * @param bool $inGame whether only a player can use it
     */
    private function sub(string $label, bool $inGame) : NamedOverload{
        $overload = new NamedOverload($this->command, $label);
        if($inGame){
            $overload->addConstraint(new InGameConstraint());
        }
        $this->command->addOverload($overload);
        return $overload;
    }

    /**
     * Adds an overload of `set <data>`.
     *
     * @param \Closure(Player, array<int|string, mixed>) : (bool|void)|\Closure(CommandSender, array<int|string, mixed>) : bool $handler
     *        registers the act of the player. Returns false when it has told the player why it could not.
     */
    private function data(string $data, bool $inGame, \Closure $handler, Parameter ...$parameters) : void{
        $overload = new SetDataOverload($this->command, $data, $this->command->getConfigData()->getChild("set")?->getChild($data));
        if($inGame){
            $overload->addConstraint(new InGameConstraint());
        }
        foreach($parameters as $parameter){
            $overload->addParameter($parameter);
        }

        $overload->setHandler(function(CommandSender $sender, array $args) use ($inGame, $handler) : bool{
            if(!$inGame){
                $handler($sender, $args);
                return true;
            }
            if(!$sender instanceof Player){
                return false;
            }
            if($handler($sender, $args) !== false){
                $this->plugin->sendMessage($sender, "commands.humanoid.set.success");
            }
            return true;
        });
        $this->command->addOverload($overload);
        $this->dataOverloads[] = $overload;
    }

    /** The item of the argument, or the item in the hand when there is no argument. Null (and tells) for an air item. */
    private function itemOf(Player $sender, mixed $argument) : ?Item{
        if($argument === null){
            return $sender->getInventory()->getItemInHand();
        }
        if($argument instanceof Item && !$argument->isNull()){
            return $argument;
        }
        $this->plugin->sendMessage($sender, "commands.humanoid.set.invalidItem", [$argument instanceof Item ? $argument->getName() : ""]);
        $this->plugin->getFeedback()->error($sender);
        return null;
    }

    /** @param array<int|string, mixed> $args */
    private function handleList(CommandSender $sender, array $args) : bool{
        $humanoids = self::getHumanoids();
        if(count($humanoids) === 0){
            $this->plugin->sendMessage($sender, "commands.humanoid.list.empty");
            return true;
        }

        $maxPage = (int) ceil(count($humanoids) / self::LIST_PER_PAGE);
        $page = min($maxPage, max(1, (int) ($args["page"] ?? 1)));

        $this->plugin->sendMessage($sender, "commands.humanoid.list.head", [$page, $maxPage, count($humanoids)]);
        foreach(array_slice($humanoids, ($page - 1) * self::LIST_PER_PAGE, self::LIST_PER_PAGE) as $humanoid){
            $pos = $humanoid->getPosition();
            $sender->sendMessage($this->plugin->translate("commands.humanoid.list.item", [
                $humanoid->getId(),
                $humanoid->getNameTag(),
                $pos->getWorld()->getFolderName(),
                $pos->getFloorX(),
                $pos->getFloorY(),
                $pos->getFloorZ()
            ], $sender));
        }
        return true;
    }

    /** @param array<int|string, mixed> $args */
    private function handleDataList(CommandSender $sender, array $args) : bool{
        $lines = [];
        foreach($this->dataOverloads as $overload){
            $lines[] = "/{$this->command->getName()} " . $overload->toUsageString($sender);
        }

        $maxPage = max(1, (int) ceil(count($lines) / self::DATA_LIST_PER_PAGE));
        $page = min($maxPage, max(1, (int) ($args["page"] ?? 1)));

        $this->plugin->sendMessage($sender, "commands.humanoid.set.list.head", [$page, $maxPage]);
        $sender->sendMessage($this->plugin->translate("commands.humanoid.set.list.item", [
            implode("\n", array_slice($lines, ($page - 1) * self::DATA_LIST_PER_PAGE, self::DATA_LIST_PER_PAGE))
        ], $sender));
        return true;
    }

    /**
     * The humanoids of every loaded world, in the order of the ids
     *
     * @return list<Humanoid>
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
