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

namespace LiteTM\LiteCore\duel;

use LiteTM\LiteCore\Kit;
use pocketmine\player\Player;

/** Midfight: diamond gear and a sword, no potions. */
final class MidfightDuel extends Duel {
	public function getMode() : string {
		return "midfight";
	}

	protected function giveKit(Player $player) : void {
		Kit::sendMidfightKit($player);
	}
}
