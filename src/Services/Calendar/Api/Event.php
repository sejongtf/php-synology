<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Services\Calendar\Api;

use Sejongtf\Synology\Api;

/**
 * SYNO.Cal.Event
 *
 * **한 클래스에 두 세대가 섞여 있다.** `create`·`delete` 와 회차·초대·제외일 메서드는 v5 이고,
 * `set`·`list`·`set_attach` 는 v3, `get` 은 v4 다. v1–v4 는 필드 이름이 다른 옛 세대라서
 * (`evt_notify_setting` ↔ `notify_setting`, `recurrence-id` ↔ `recurrence_id`, 문자열 시각 ↔
 * Unix 초) v5 로 만든 일정을 `set` 으로 고치려면 다른 모양으로 보내야 한다. 이 고정을 v5 로
 * 옮길지는 tests/Integration/CalendarTest.php 를 실기기에서 돌려 보고 정한다.
 *
 * @method array list(array $params)
 * @method array search(array $params)
 * @method array create(array $params)
 * @method array set(array $params)
 * @method array subevent_set(array $params)
 * @method array invite_event_set(array $params)
 * @method array invite_subevent_set(array $params)
 * @method array set_exdate(array $params)
 * @method array set_personal_property(array $params)
 * @method array set_attach(array $params)
 * @method array get(array $params)
 * @method array reply(array $params)
 */
class Event extends Api
{
    const API_NAME = 'SYNO.Cal.Event';

    protected array $methods = [
        'create' => 5,
        'set' => 3,
        'list' => 3,
        'search' => 1,
        'delete' => 5,
        'set_attach' => 3,
        'get' => 4,
        'reply' => 1,

        // v5 에만 있다. 반복 일정의 한 회차 수정, 초대받은 사람 쪽 사본 수정, 회차 제외,
        // 개인 표시 여부(is_visible).
        'subevent_set' => 5,
        'invite_event_set' => 5,
        'invite_subevent_set' => 5,
        'set_exdate' => 5,
        'set_personal_property' => 5,
    ];

    /**
     * @param  int  $evt_id  일정 ID
     * @return array|null
     */
    public function delete($evt_id)
    {
        return $this->request(__FUNCTION__, $this->methods[__FUNCTION__], ['evt_id' => $evt_id]);
    }
}
