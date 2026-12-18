<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Services\Calendar\Api;

use Sejongtf\Synology\Api;

/**
 * SYNO.Cal.Proxy
 *
 * tools/generate-apis.php 가 레지스트리에서 만든 뼈대다. 레지스트리에는 파라미터
 * 시그니처가 없으므로 메서드는 매직 호출(`$api->method([...])`)로 쓴다.
 * 파라미터를 명시하고 싶으면 이 파일에 직접 메서드를 적으면 된다 — 한 번 있는 파일은
 * 생성기가 다시 건드리지 않는다.
 *
 * @method mixed cal_list(array $params = [])
 * @method mixed task_create(array $params = [])
 * @method mixed task_create_ics(array $params = [])
 * @method mixed task_list(array $params = [])
 * @method mixed task_update(array $params = [])
 */
class Proxy extends Api
{
    const API_NAME = 'SYNO.Cal.Proxy';

    // Calendar 핸들러는 값을 JSON 으로 읽는다. Api::QUOTE_STRINGS 참고.
    const QUOTE_STRINGS = true;

    /** @var array<string, int> */
    protected array $methods = [
        'cal_list' => 1,
        'task_create' => 1,
        'task_create_ics' => 1,
        'task_list' => 1,
        'task_update' => 1,
    ];
}
