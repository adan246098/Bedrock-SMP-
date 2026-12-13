


<?php

declare(strict_types=1);

namespace BedrockSMP;

use pocketmine\plugin\PluginBase;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\world\Position;

final class Main extends PluginBase{

    protected function onEnable() : void{
        $this->getServer()->getCommandMap()->register(
            "bedrocksmp",
            new SpawnCommand($this)
        );

        $this->getLogger()->info("VIRALDO SMP loaded!");
    }
}

final class SpawnCommand extends Command{

    public function __construct(
        private Main $plugin
    ){
        parent::__construct("spawn", "Teleport to SMP spawn");
        $this->setPermission(null);
    }

    public function execute(
        CommandSender $sender,
        string $commandLabel,
        array $args
    ) : void{

        if(!$sender instanceof Player){
            $sender->sendMessage("Players only!");
            return;
        }

        if(strtolower($this->getName()) === "spawn"){
            $config = $this->plugin->getConfig();

            if(!$config->exists("spawn.world")){
                $sender->sendMessage("§cSpawn has not been set!");
                return;
            }

            $world = $this->plugin->getServer()
                ->getWorldManager()
                ->getWorldByName($config->get("spawn.world"));

            if($world === null){
                $sender->sendMessage("§cSpawn world is unavailable!");
                return;
            }

            $position = new Position(
                (float) $config->get("spawn.x"),
                (float) $config->get("spawn.y"),
                (float) $config->get("spawn.z"),
                $world
            );

            $sender->teleport($position);
            $sender->sendMessage("§aWelcome to §6VIRALDO SMP§a!");
        }
    }
}
