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

use LiteTM\LiteCore\Kit;
use LiteTM\LiteCore\Main;
use LiteTM\LiteCore\PlayerData;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class LobbyCommand extends LiteCommand {
	public function __construct(Main $plugin) {
		parent::__construct($plugin, "hub", "Teleport to the lobby", "/hub", "litecore.lobby", ["spawn", "lobby"]);
	}

	protected function run(CommandSender $sender, string $label, array $args) : void {
		if (!$sender instanceof Player) {
			$sender->sendMessage("This command can only be used in-game!");
			return;
		}
		if (PlayerData::inCombat($sender)) {
			$sender->sendMessage(Main::prefix() . "§cYou can't go to lobby when combat!");
			return;
		}
		if ($this->plugin->getDuelManager()->isInDuel($sender)) {
			$sender->sendMessage(Main::prefix() . "§cYou can't go to lobby during a duel!");
			return;
		}
		Kit::toLobby($sender);
		if ($this->plugin->getQueueManager()->isInQueue($sender)) {
			Kit::sendQueueKit($sender);
		}
		$sender->sendMessage(Main::prefix() . "§aTeleported to hub!");
	}
}
