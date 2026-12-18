<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Services\Calendar\Api;

use Sejongtf\Synology\Api;

class Timezone extends Api
{
    const API_NAME = 'SYNO.Cal.Timezone';

    // Calendar 핸들러는 값을 JSON 으로 읽는다. Api::QUOTE_STRINGS 참고.
    const QUOTE_STRINGS = true;

    protected array $methods = [
        'list' => 5,
    ];
}
