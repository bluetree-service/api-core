<?php

declare(strict_types=1);

namespace Bluetree\Api\Core\Tests;

use Bluetree\Api\Core\Helpers\Validate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints as Assert;

#[CoversClass(Validate::class)]
class ValidateTest extends TestCase
{
    public function testAMessageSharedByTwoConstraintsIsReportedOnce(): void
    {
        $input = new class {
            #[Assert\NotNull(message: 'Rate is wrong.')]
            #[Assert\NotBlank(message: 'Rate is wrong.')]
            public mixed $rate = null;

            #[Assert\NotNull(message: 'Month is wrong.')]
            public ?string $month = null;
        };

        self::assertSame(['Rate is wrong.', 'Month is wrong.'], (new Validate())->check($input));
    }
}
