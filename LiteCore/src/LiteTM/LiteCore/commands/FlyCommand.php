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
use LiteTM\LiteCore\Settings;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

/** /fly <on|off>: flying in the lobby. */
final class FlyCommand extends LiteCommand {
	public function __construct(Main $plugin) {
		parent::__construct($plugin, "fly", "Fly In The Lobby", "/fly <on|off>", "litecore.fly");
		$this->setPermissionMessage(Main::prefix() . TextFormat::RED . "You need [VIP] rank to use fly command!, checkout " . Settings::str("discord", "discord.gg/yourinvite"));
	}

	protected function run(CommandSender $sender, string $label, array $args) : void {
		if (!$sender instanceof Player) {
			$sender->sendMessage(Main::prefix() . "You can execute this command only in-game");
			return;
		}
		$mode = strtolower($args[0] ?? "");
		if ($mode !== "on" && $mode !== "off") {
			$sender->sendMessage(Main::prefix() . "/fly <on/off>");
			return;
		}
		if ($sender->getWorld() !== $this->plugin->getServer()->getWorldManager()->getDefaultWorld()) {
			$sender->sendMessage(Main::prefix() . TextFormat::RED . "You can only run this command in lobby!");
			return;
		}
		$sender->setAllowFlight($mode === "on");
		if ($mode === "off") {
			$sender->setFlying(false);
		}
		$sender->sendMessage(Main::prefix() . ($mode === "on" ? TextFormat::GREEN . "Fly Mode Is Enabled!" : TextFormat::RED . "Fly Mode Is Disabled!"));
	}
}
