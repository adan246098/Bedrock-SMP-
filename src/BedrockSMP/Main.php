
<?php

declare(strict_types=1);

namespace BedrockSMP;

use pocketmine\plugin\PluginBase;

final class Main extends PluginBase{

    protected function onEnable() : void{
        $this->getLogger()->info("Bedrock SMP plugin loaded successfully!");
    }
}
