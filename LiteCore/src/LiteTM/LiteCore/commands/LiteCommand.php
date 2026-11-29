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

use LiteTM\LiteCore\AntiCrash;
use LiteTM\LiteCore\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/** Base class for LiteCore commands: run() is guarded by AntiCrash. */
abstract class LiteCommand extends Command {
	public function __construct(protected Main $plugin, string $name, string $description, string $usage, string $permission, array $aliases = []) {
		parent::__construct($name, $description, $usage, $aliases);
		$this->setPermission($permission);
	}

	abstract protected function run(CommandSender $sender, string $label, array $args) : void;

	final public function execute(CommandSender $sender, string $commandLabel, array $args) : void {
		AntiCrash::run("/" . $this->getName(), fn() => $this->run($sender, $commandLabel, array_values($args)), function() use ($sender) : void {
			$sender->sendMessage(Main::prefix() . "§cSomething went wrong running this command. It was logged for the staff.");
			if ($sender instanceof Player) {
				AntiCrash::rescue($sender);
			}
		});
	}
}
