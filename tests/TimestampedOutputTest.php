<?php

declare(strict_types=1);

namespace Bluetree\Api\Core\Tests;

use BlueConsole\Style;
use Bluetree\Api\Core\Console\TimestampedOutput;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Helper\FormatterHelper;
use Symfony\Component\Console\Input\ArrayInput;

class TimestampedOutputTest extends TestCase
{
    private const STAMP = '/\d{4}-\d\d-\d\d \d\d:\d\d:\d\d /';

    /** @var resource */
    private $stream;

    private function stampedOutput(bool $decorated = false): TimestampedOutput
    {
        $output = new TimestampedOutput(decorated: $decorated);
        $this->stream = \fopen('php://memory', 'w+');
        (new \ReflectionProperty(\Symfony\Component\Console\Output\StreamOutput::class, 'stream'))
            ->setValue($output, $this->stream);

        return $output;
    }

    private function written(): string
    {
        \rewind($this->stream);

        return \preg_replace(self::STAMP, '@', \stream_get_contents($this->stream));
    }

    public function testLineBuiltFromManyWritesIsStampedOnce(): void
    {
        $output = $this->stampedOutput();
        $output->write('[ INFO ]');
        $output->write('   ');
        $output->writeln('one');
        $output->writeln('two');

        self::assertSame("@[ INFO ]   one\n@two\n", $this->written());
    }

    public function testBlankAndIndentedLinesAreNotStamped(): void
    {
        $output = $this->stampedOutput(true);
        $output->write("\n\n");
        $output->writeln('');
        $output->writeln('<bg=green>   </>');
        $output->writeln('<bg=green>  done</>');
        $output->writeln('<bg=green>flush</>');

        self::assertSame(
            "\n\n\n\e[42m   \e[49m\n\e[42m  done\e[49m\n@\e[42mflush\e[49m\n",
            $this->written()
        );
    }

    public function testEveryLineOfAMultilineMessageIsStamped(): void
    {
        $output = $this->stampedOutput();
        $output->write("a\n\nb\n");
        $output->write('c');

        self::assertSame("@a\n\n@b\n@c", $this->written());
    }

    public function testStyleMessagesCarryOneStamp(): void
    {
        $style = new Style(new ArrayInput([]), $this->stampedOutput(), new FormatterHelper());
        $style->infoMessage('Clearing config cache...');
        $style->okMessage('config cache cleared.');

        self::assertMatchesRegularExpression(
            '/^@\[ INFO \] +Clearing config cache\.\.\.\n@\[  OK  \] +config cache cleared\.\n$/',
            $this->written()
        );
    }

    public function testSuccessBlockIsNotStamped(): void
    {
        $style = new Style(new ArrayInput([]), $this->stampedOutput(true), new FormatterHelper());
        $style->success('Cache clearing process completed.');

        self::assertStringContainsString('[SUCCESS] Cache clearing process completed.', $this->written());
        self::assertStringNotContainsString('@', $this->written());
    }
}
