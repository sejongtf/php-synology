<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Tests\Fixtures;

use Sejongtf\Synology\Api;

class StubApi extends Api
{
    const API_NAME = 'SYNO.Test.Stub';

    protected array $methods = [
        'list' => 3,
        'get' => 1,
    ];
}
