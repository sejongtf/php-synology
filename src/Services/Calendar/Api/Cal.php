<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Services\Calendar\Api;

use Sejongtf\Synology\Api;

/**
 * SYNO.Cal.Cal
 *
 * `set` 은 바뀐 필드만 보내는 방식이 아니다. 패키지 바이너리를 보면 서버가 `cal_id`,
 * `original_cal_id` 와 `create` 의 필드(`cal_type` 제외)를 모두 필수로 검사하므로,
 * `get` 으로 받은 캘린더를 통째로 고쳐 보내는 것이 안전하다(정적 분석, 실기기 미확인).
 *
 * @method array|null create(array $params)
 * @method array|null set(array $params)
 */
class Cal extends Api
{
    const API_NAME = 'SYNO.Cal.Cal';

    // Calendar 핸들러는 값을 JSON 으로 읽는다. Api::QUOTE_STRINGS 참고.
    const QUOTE_STRINGS = true;

    protected array $methods = [
        'create' => 5,
        'list' => 5,
        'get' => 5,
        'set' => 5,
        'delete' => 5,
    ];

    /**
     * @param  string  $calType  'event', 'todo', 'all' 중 하나
     * @return array
     */
    public function list(string $calType)
    {
        return $this->request('list', 5, ['cal_type' => $calType]);
    }

    /**
     * @return array
     */
    public function get(string $calId)
    {
        return $this->request('get', 5, ['cal_id' => $calId]);
    }

    /**
     * @return array|null
     */
    public function delete(string $calId)
    {
        return $this->request(__FUNCTION__, $this->methods[__FUNCTION__], ['cal_id' => $calId]);
    }
}
