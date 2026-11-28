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

/** Nodebuff: diamond gear, healing potions and pearls; last one standing wins. */
final class NodebuffDuel extends Duel {
	public function getMode() : string {
		return "nodebuff";
	}

	protected function giveKit(Player $player) : void {
		Kit::sendNodebuffKit($player);
	}
}
