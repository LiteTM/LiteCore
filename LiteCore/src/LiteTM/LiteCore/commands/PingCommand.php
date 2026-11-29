<?php

/**
 *  _     _ _      _____ __  __
 * | |   (_) |__  |   _|  \/  |
 * | |   | | __/ _ \| | | |\/| |
 * | |___| | ||  __/| | | |  | |
 * |_____|_|\__\___||_| |_|  |_|
 * LiteCore
 * Made by LiteTM (LiteTeam).
 * Open source; free to use, modify, and share.
 * Keep this attribution and DISCLAIMER.txt with copies and forks.
 */

declare(strict_types=1);

namespace LiteTM\LiteCore\commands;

use LiteTM\LiteCore\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

/** /ping [player]: shows a ping. */
final class PingCommand extends LiteCommand {
	public function __construct(Main $plugin) {
		parent::__construct($plugin, "ping", "Check Your Or Someone Else's Ping On The Server!", "/ping [player]", "litecore.ping");
	}

	protected function run(CommandSender $sender, string $label, array $args) : void {
		if (!isset($args[0])) {
			if (!$sender instanceof Player) {
				$sender->sendMessage("Usage: /ping <player>");
				return;
			}
			$sender->sendMessage(Main::prefix() . TextFormat::colorize("&cYour Ping In The Server is: &a" . $sender->getNetworkSession()->getPing()));
			return;
		}
		$player = $this->plugin->getServer()->getPlayerExact($args[0]);
		if ($player === null) {
			$sender->sendMessage(Main::prefix() . TextFormat::colorize("&cThe Selected Player is currently offline!"));
			return;
		}
		$sender->sendMessage(Main::prefix() . TextFormat::colorize("&c" . $player->getName() . "'s Ping In The Server is: &a" . $player->getNetworkSession()->getPing()));
	}
}
