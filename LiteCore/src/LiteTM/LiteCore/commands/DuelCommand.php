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
use LiteTM\LiteCore\PlayerData;
use LiteTM\LiteCore\Settings;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use pocketmine\world\sound\XpCollectSound;

/** /duel <player> <mode> sends a request and /accept <player> starts it. */
final class DuelCommand extends LiteCommand {
	private array $requests = [];

	public function __construct(Main $plugin) {
		parent::__construct($plugin, "duel", "Challenge a player to a duel", "/duel <player> <mode> | /accept <player>", "litecore.duel", ["accept"]);
	}

	protected function run(CommandSender $sender, string $label, array $args) : void {
		if (!$sender instanceof Player) {
			$sender->sendMessage("§cThis command can only be used in-game!");
			return;
		}
		if (strtolower($label) === "accept") {
			if (count($args) !== 1) {
				$sender->sendMessage("§cUsage: /accept <player>");
				return;
			}
			$this->accept($sender, $args[0]);
			return;
		}
		if (count($args) !== 2) {
			$sender->sendMessage("§cUsage: /duel <player> <mode>");
			return;
		}
		$this->request($sender, $args[0], strtolower($args[1]));
	}

	private function busy(Player $player) : bool {
		$main = $this->plugin;
		return $main->getDuelManager()->isInDuel($player) || $main->getQueueManager()->isInQueue($player)
			|| PlayerData::inCombat($player);
	}

	private function request(Player $sender, string $targetName, string $mode) : void {
		$target = $this->plugin->getServer()->getPlayerByPrefix($targetName);
		if ($target === null) {
			$sender->sendMessage("§cPlayer not found!");
			return;
		}
		if ($target === $sender) {
			$sender->sendMessage("§cYou cannot duel yourself!");
			return;
		}
		if ($this->busy($sender) || $this->busy($target)) {
			$sender->sendMessage("§cYou or the target player is busy (duel, queue or combat)!");
			return;
		}
		if (!in_array($mode, Settings::MODES, true)) {
			$sender->sendMessage("§cInvalid duel mode! Available modes: " . implode(", ", Settings::MODES));
			return;
		}
		$this->requests[$target->getName()] = ["challenger" => $sender->getName(), "mode" => $mode, "time" => time()];
		$sender->sendMessage("§7You have sent an invite to " . TextFormat::RESET . $target->getName() . " §7for " . TextFormat::RESET . $mode);
		$target->sendMessage($sender->getName() . " §7has challenged you for a " . TextFormat::RESET . $mode . " §7match!");
		$target->broadcastSound(new XpCollectSound(), [$target]);
		$target->sendMessage("§aType /accept " . $sender->getName() . " to accept the duel");
	}

	private function accept(Player $sender, string $challengerName) : void {
		$request = $this->requests[$sender->getName()] ?? null;
		if ($request === null) {
			$sender->sendMessage("§cYou don't have any pending duel requests!");
			return;
		}
		if (strcasecmp($request["challenger"], $challengerName) !== 0) {
			$sender->sendMessage("§cThis player hasn't sent you a duel request!");
			return;
		}
		unset($this->requests[$sender->getName()]);
		if (time() - $request["time"] > Settings::int("duel-request-seconds", 30)) {
			$sender->sendMessage("§cDuel request has expired!");
			return;
		}
		$challenger = $this->plugin->getServer()->getPlayerExact($request["challenger"]);
		if ($challenger === null) {
			$sender->sendMessage("§cPlayer is no longer online!");
			return;
		}
		if ($this->busy($sender) || $this->busy($challenger)) {
			$sender->sendMessage("§cYou or that player is busy right now!");
			return;
		}
		$this->plugin->getDuelManager()->start($challenger, $sender, $request["mode"]);
	}
}
