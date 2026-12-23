<?php

declare(strict_types=1);

namespace Bluetree\Api\Core\Console;

use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * Console output with the clock in front of every line, save blank and indented ones.
 *
 * The long-running commands in the queue-listeners container write into the
 * container log, next to supervisord's own timestamped lines. Without this a
 * line like "Pobrano przed chwilą — przebieg pominięty." says nothing about
 * when it happened, which is the one thing worth knowing when reading back an
 * hour of the fetcher's passes.
 */
class TimestampedOutput extends ConsoleOutput
{
    /**
     * One line is often built from several writes (the style helpers do so),
     * and only the first of them may carry the clock.
     */
    private bool $atLineStart = true;

    protected function doWrite(string $message, bool $newline): void
    {
        $lineStart = $this->atLineStart ? '^' : '(?<=\n)';

        if ($message !== '' || $newline) {
            $this->atLineStart = $newline || \str_ends_with($message, "\n");
        }

        // Blank lines are spacing, and indented ones belong to a block (the
        // [SUCCESS] box) or to the line above; stamping them only adds noise.
        $message = \preg_replace(
            '/' . $lineStart . '(?=(?:\e\[[\d;]*m)*[^\s\e])/m',
            \date('Y-m-d H:i:s') . ' ',
            $message
        );

        parent::doWrite($message, $newline);
    }
}
