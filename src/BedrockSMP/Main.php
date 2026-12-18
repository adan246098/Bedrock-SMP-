<?php

declare(strict_types=1);

namespace BedrockSMP;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\world\Position;

final class Main extends PluginBase{

    /** @var array<string, string> */
    private array $teleportRequests = [];

    /** @var array<string, array<string, mixed>> */
    private array $rankDefinitions = [
        "member" => ["display" => "§7Member", "kit" => "member"],
        "vip" => ["display" => "§aVIP", "kit" => "vip"],
        "mvp" => ["display" => "§bMVP", "kit" => "mvp"],
        "legend" => ["display" => "§6Legend", "kit" => "legend"],
        "admin" => ["display" => "§cAdmin", "kit" => "admin"]
    ];

    protected function onEnable() : void{
        @mkdir($this->getDataFolder());
        $this->saveDefaultConfig();

        foreach([
            "spawn", "setspawn", "sethome", "home", "tpa", "tpaccept",
            "tpdeny", "bal", "pay", "rank", "give", "remove", "rankgive", "rankremove", "op",
            "unop", "kit"
        ] as $name){
            $this->getServer()->getCommandMap()->register("viraldosmp", new SMPCommand($this, $name));
        }

        $this->getLogger()->info("VIRALDO SMP core, ranks and kits enabled.");
    }

    public function isAdmin(CommandSender $sender) : bool{
        return $sender->hasPermission("viraldosmp.admin") ||
            ($sender instanceof Player && $this->getServer()->isOp($sender->getName()));
    }

    public function giveRank(string $playerName, string $rank) : bool{
        $rankKey = strtolower($rank);
        if(!isset($this->rankDefinitions[$rankKey])){
            return false;
        }
        $this->getConfig()->setNested("ranks." . strtolower($playerName), $rankKey);
        $this->getConfig()->save();
        $player = $this->getServer()->getPlayerExact($playerName);
        if($player !== null){
            $player->sendMessage("§aYour rank is now " . $this->rankDisplay($rankKey) . "§a!");
        }
        return true;
    }

    public function removeRank(string $playerName) : void{
        $this->getConfig()->removeNested("ranks." . strtolower($playerName));
        $this->getConfig()->save();
        $player = $this->getServer()->getPlayerExact($playerName);
        if($player !== null){
            $player->sendMessage("§eYour custom rank was removed. You are now §7Member§e.");
        }
    }

    public function getRank(string $playerName) : string{
        $rank = strtolower((string) $this->getConfig()->getNested("ranks." . strtolower($playerName), "member"));
        return isset($this->rankDefinitions[$rank]) ? $rank : "member";
    }

    public function rankDisplay(string $rank) : string{
        return (string) ($this->rankDefinitions[strtolower($rank)]["display"] ?? "§7Member");
    }

    /** @return string[] */
    public function getRankNames() : array{
        return array_keys($this->rankDefinitions);
    }

    public function giveRankKit(Player $player, string $requestedRank) : void{
        $rank = strtolower($requestedRank);
        if(!isset($this->rankDefinitions[$rank])){
            $player->sendMessage("§cUnknown rank kit. Available: §e" . implode(", ", $this->getRankNames()));
            return;
        }
        if($this->getRank($player->getName()) !== $rank && !$this->isAdmin($player)){
            $player->sendMessage("§cYou can only claim the kit for your own rank.");
            return;
        }

        $items = match($rank){
            "vip" => [VanillaItems::STONE_SWORD(), VanillaItems::IRON_PICKAXE(), VanillaItems::COOKED_BEEF()->setCount(16)],
            "mvp" => [VanillaItems::IRON_SWORD(), VanillaItems::IRON_PICKAXE(), VanillaItems::COOKED_BEEF()->setCount(24), VanillaItems::GOLDEN_APPLE()],
            "legend" => [VanillaItems::DIAMOND_SWORD(), VanillaItems::DIAMOND_PICKAXE(), VanillaItems::COOKED_BEEF()->setCount(32), VanillaItems::GOLDEN_APPLE()->setCount(2)],
            "admin" => [VanillaItems::DIAMOND_SWORD(), VanillaItems::DIAMOND_PICKAXE(), VanillaItems::GOLDEN_APPLE()->setCount(3), VanillaItems::GOLDEN_CARROT()->setCount(16)],
            default => [VanillaItems::WOODEN_SWORD(), VanillaItems::STONE_PICKAXE(), VanillaItems::BREAD()->setCount(8)]
        };

        foreach($items as $item){
            $leftovers = $player->getInventory()->addItem($item);
            foreach($leftovers as $leftover){
                $player->getWorld()->dropItem($player->getPosition(), $leftover);
            }
        }
        $player->sendMessage("§aYou received the §e" . strtoupper($rank) . " §akit!");
    }

    public function setSpawn(Player $player) : void{
        $world = $player->getWorld();
        $this->getConfig()->setNested("spawn.world", $world->getFolderName());
        $this->getConfig()->setNested("spawn.x", $player->getPosition()->getX());
        $this->getConfig()->setNested("spawn.y", $player->getPosition()->getY());
        $this->getConfig()->setNested("spawn.z", $player->getPosition()->getZ());
        $this->getConfig()->save();
    }

    public function teleportToSpawn(Player $player) : void{
        $config = $this->getConfig();
        $worldName = $config->getNested("spawn.world");
        if(!is_string($worldName) || $worldName === ""){
            $player->sendMessage("§cSpawn has not been set yet.");
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName($worldName);
        if($world === null){
            $player->sendMessage("§cThe spawn world is not loaded.");
            return;
        }
        $player->teleport(new Position(
            (float) $config->getNested("spawn.x", 0),
            (float) $config->getNested("spawn.y", 64),
            (float) $config->getNested("spawn.z", 0),
            $world
        ));
        $player->sendMessage("§aWelcome to §6VIRALDO SMP§a!");
    }

    public function setHome(Player $player) : void{
        $key = strtolower($player->getName());
        $world = $player->getWorld();
        $this->getConfig()->setNested("homes." . $key, [
            "world" => $world->getFolderName(),
            "x" => $player->getPosition()->getX(),
            "y" => $player->getPosition()->getY(),
            "z" => $player->getPosition()->getZ()
        ]);
        $this->getConfig()->save();
        $player->sendMessage("§aHome saved! Use §e/home §ato return.");
    }

    public function teleportHome(Player $player) : void{
        $home = $this->getConfig()->getNested("homes." . strtolower($player->getName()));
        if(!is_array($home) || !isset($home["world"])){
            $player->sendMessage("§cYou have not set a home. Use /sethome.");
            return;
        }
        $world = $this->getServer()->getWorldManager()->getWorldByName((string) $home["world"]);
        if($world === null){
            $player->sendMessage("§cYour home world is not loaded.");
            return;
        }
        $player->teleport(new Position(
            (float) ($home["x"] ?? 0),
            (float) ($home["y"] ?? 64),
            (float) ($home["z"] ?? 0),
            $world
        ));
        $player->sendMessage("§aTeleported home!");
    }

    public function requestTeleport(Player $sender, string $targetName) : void{
        $target = $this->getServer()->getPlayerExact($targetName);
        if($target === null){
            $sender->sendMessage("§cThat player is not online. Check the exact username.");
            return;
        }
        if($target === $sender){
            $sender->sendMessage("§cYou cannot send a request to yourself.");
            return;
        }
        $this->teleportRequests[strtolower($target->getName())] = $sender->getName();
        $sender->sendMessage("§aTeleport request sent to §e" . $target->getName() . "§a.");
        $target->sendMessage("§e" . $sender->getName() . " §awants to teleport to you. Use §e/tpaccept §aor §c/tpdeny§a.");
    }

    public function acceptTeleport(Player $target) : void{
        $key = strtolower($target->getName());
        $senderName = $this->teleportRequests[$key] ?? null;
        if($senderName === null){
            $target->sendMessage("§cYou have no pending teleport request.");
            return;
        }
        unset($this->teleportRequests[$key]);
        $sender = $this->getServer()->getPlayerExact($senderName);
        if($sender === null){
            $target->sendMessage("§cThat player is no longer online.");
            return;
        }
        $sender->teleport($target->getPosition());
        $sender->sendMessage("§aTeleport request accepted!");
        $target->sendMessage("§aTeleport request accepted.");
    }

    public function denyTeleport(Player $target) : void{
        $key = strtolower($target->getName());
        $senderName = $this->teleportRequests[$key] ?? null;
        if($senderName === null){
            $target->sendMessage("§cYou have no pending teleport request.");
            return;
        }
        unset($this->teleportRequests[$key]);
        $target->sendMessage("§cTeleport request denied.");
        $sender = $this->getServer()->getPlayerExact($senderName);
        if($sender !== null){
            $sender->sendMessage("§c" . $target->getName() . " denied your teleport request.");
        }
    }

    public function getBalance(string $playerName) : int{
        return max(0, (int) $this->getConfig()->getNested("balances." . strtolower($playerName), 1000));
    }

    public function setBalance(string $playerName, int $amount) : void{
        $this->getConfig()->setNested("balances." . strtolower($playerName), max(0, $amount));
        $this->getConfig()->save();
    }
}

final class SMPCommand extends Command{

    public function __construct(private Main $plugin, string $name){
        parent::__construct($name, "VIRALDO SMP " . $name . " command");
        $this->setPermission(null);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args) : void{
        $name = strtolower($this->getName());

        if(in_array($name, ["setspawn", "give", "remove", "rankgive", "rankremove", "op", "unop"], true) && !$this->plugin->isAdmin($sender)){
            $sender->sendMessage("§cYou need admin permission to use this command.");
            return;
        }

        switch($name){
            case "setspawn":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                $this->plugin->setSpawn($sender);
                $sender->sendMessage("§aVIRALDO SMP spawn saved!");
                return;

            case "spawn":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                $this->plugin->teleportToSpawn($sender);
                return;

            case "sethome":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                $this->plugin->setHome($sender);
                return;

            case "home":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                $this->plugin->teleportHome($sender);
                return;

            case "tpa":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                if(!isset($args[0])){ $sender->sendMessage("§eUsage: /tpa <player>"); return; }
                $this->plugin->requestTeleport($sender, (string) $args[0]);
                return;

            case "tpaccept":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                $this->plugin->acceptTeleport($sender);
                return;

            case "tpdeny":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                $this->plugin->denyTeleport($sender);
                return;

            case "bal":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                $sender->sendMessage("§6Balance: §e$" . number_format($this->plugin->getBalance($sender->getName())));
                return;

            case "pay":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                if(count($args) < 2){ $sender->sendMessage("§eUsage: /pay <player> <amount>"); return; }
                $target = $this->plugin->getServer()->getPlayerExact((string) $args[0]);
                $amountText = (string) $args[1];
                if($target === null || $target === $sender){ $sender->sendMessage("§cChoose another player who is online."); return; }
                if(!ctype_digit($amountText) || (int) $amountText < 1){ $sender->sendMessage("§cEnter a whole number greater than zero."); return; }
                $amount = (int) $amountText;
                $senderBalance = $this->plugin->getBalance($sender->getName());
                if($amount > $senderBalance){ $sender->sendMessage("§cYou do not have enough money."); return; }
                $this->plugin->setBalance($sender->getName(), $senderBalance - $amount);
                $this->plugin->setBalance($target->getName(), $this->plugin->getBalance($target->getName()) + $amount);
                $sender->sendMessage("§aYou paid §e$" . number_format($amount) . " §ato " . $target->getName() . ".");
                $target->sendMessage("§aYou received §e$" . number_format($amount) . " §afrom " . $sender->getName() . ".");
                return;

            case "rank":
                if(!isset($args[0])){
                    $rank = $sender instanceof Player ? $this->plugin->getRank($sender->getName()) : "member";
                    $sender->sendMessage("§eRanks: §f" . implode(", ", $this->plugin->getRankNames()));
                    $sender->sendMessage("§eYour rank: " . $this->plugin->rankDisplay($rank));
                    return;
                }
                $sender->sendMessage("§eUsage: /rank");
                return;

            case "give":
            case "rankgive":
                if(count($args) < 2){ $sender->sendMessage("§eUsage: /give <player> <rank>"); return; }
                if(!$this->plugin->giveRank((string) $args[0], (string) $args[1])){
                    $sender->sendMessage("§cUnknown rank. Available: §e" . implode(", ", $this->plugin->getRankNames()));
                    return;
                }
                $sender->sendMessage("§aAssigned §e" . strtolower((string) $args[1]) . " §arank to §e" . $args[0] . "§a.");
                return;

            case "remove":
            case "rankremove":
                if(!isset($args[0])){ $sender->sendMessage("§eUsage: /remove <player> rank"); return; }
                $this->plugin->removeRank((string) $args[0]);
                $sender->sendMessage("§aRemoved custom rank from §e" . $args[0] . "§a.");
                return;

            case "op":
                if(!isset($args[0])){ $sender->sendMessage("§eUsage: /op <player>"); return; }
                $this->plugin->getServer()->getOps()->add((string) $args[0]);
                $sender->sendMessage("§aOperator access granted to §e" . $args[0] . "§a.");
                return;

            case "unop":
                if(!isset($args[0])){ $sender->sendMessage("§eUsage: /unop <player>"); return; }
                $this->plugin->getServer()->getOps()->remove((string) $args[0]);
                $sender->sendMessage("§eOperator access removed from §f" . $args[0] . "§e.");
                return;

            case "kit":
                if(!$sender instanceof Player){ $sender->sendMessage("Use this command in-game."); return; }
                if(!isset($args[0])){ $sender->sendMessage("§eUsage: /kit <rank>"); return; }
                $this->plugin->giveRankKit($sender, (string) $args[0]);
                return;
        }
    }
}
