<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Services\Calendar\Api;

use Sejongtf\Synology\Api;

/**
 * SYNO.Cal.SyncUser
 *
 * tools/generate-apis.php 가 레지스트리에서 만든 뼈대다. 레지스트리에는 파라미터
 * 시그니처가 없으므로 메서드는 매직 호출(`$api->method([...])`)로 쓴다.
 * 파라미터를 명시하고 싶으면 이 파일에 직접 메서드를 적으면 된다 — 한 번 있는 파일은
 * 생성기가 다시 건드리지 않는다.
 *
 * @method mixed check_convert_fake_email_status(array $params = [])
 * @method mixed convert_fake_email(array $params = [])
 * @method mixed has_converted_fake_email(array $params = [])
 * @method mixed sync(array $params = [])
 */
class SyncUser extends Api
{
    const API_NAME = 'SYNO.Cal.SyncUser';

    // Calendar 핸들러는 값을 JSON 으로 읽는다. Api::QUOTE_STRINGS 참고.
    const QUOTE_STRINGS = true;

    /** @var array<string, int> */
    protected array $methods = [
        'check_convert_fake_email_status' => 1,
        'convert_fake_email' => 1,
        'has_converted_fake_email' => 1,
        'sync' => 1,
    ];
}
