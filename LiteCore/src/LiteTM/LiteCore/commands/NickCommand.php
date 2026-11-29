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
use LiteTM\LiteCore\RankHook;
use LiteTM\LiteCore\Settings;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

/** /nick picks a random nickname, /customnick <name> sets one, "reset" removes it. */
final class NickCommand extends LiteCommand {
	public function __construct(Main $plugin) {
		parent::__construct($plugin, "nick", "Hide your name behind a nickname", "/nick [reset] | /customnick <name|reset>", "litecore.nick", ["customnick"]);
	}

	protected function run(CommandSender $sender, string $label, array $args) : void {
		if (!$sender instanceof Player) {
			$sender->sendMessage("This command can only be used in-game!");
			return;
		}
		if (strtolower($args[0] ?? "") === "reset") {
			$this->apply($sender, $sender->getName());
			$sender->sendMessage(Main::prefix() . TextFormat::GREEN . "Nickname reset.");
			return;
		}
		if (strtolower($label) === "customnick") {
			$nick = implode(" ", $args);
			$error = match (true) {
				$nick === "" => "Usage: /customnick <name|reset>",
				strlen($nick) < 3 => "Nicknames must be at least 3 characters.",
				strlen($nick) > 16 => "Nicknames must be at most 16 characters.",
				preg_match('/^[a-zA-Z0-9 ]+$/', $nick) !== 1 => "Nicknames must be alphanumeric.",
				$this->inUse($nick, $sender) => "That nickname is currently in use.",
				default => null,
			};
			if ($error !== null) {
				$sender->sendMessage(Main::prefix() . TextFormat::RED . $error);
				return;
			}
		} else {
			$names = Settings::nicknames();
			if (count($names) === 0) {
				$sender->sendMessage(Main::prefix() . TextFormat::RED . "No nicknames are set up in nicknames.txt.");
				return;
			}
			$nick = $names[array_rand($names)];
		}
		$this->apply($sender, $nick);
		$sender->sendMessage(TextFormat::GREEN . "Nickname changed to " . $nick . ".");
		$sender->sendMessage(TextFormat::GRAY . "Reset it using /nick reset.");
	}

	private function inUse(string $nick, Player $self) : bool {
		foreach ($this->plugin->getServer()->getOnlinePlayers() as $p) {
			if ($p !== $self && (strcasecmp($p->getName(), $nick) === 0 || strcasecmp($p->getDisplayName(), $nick) === 0)) {
				return true;
			}
		}
		return false;
	}

	private function apply(Player $player, string $nick) : void {
		$player->setDisplayName($nick);
		RankHook::updateNameTag($player);
	}
}
