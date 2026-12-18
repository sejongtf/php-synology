<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Services\Calendar\Api;

use Sejongtf\Synology\Api;

/**
 * SYNO.Cal.Event
 *
 * 일정 CRUD 는 v5 다. v1–v4 는 필드 이름이 다른 옛 세대라(`evt_notify_setting` ↔
 * `notify_setting`, `recurrence-id` ↔ `recurrence_id`, 문자열 시각 ↔ Unix 초) `create` 만 v5 이던
 * 때는 v5 로 만든 일정을 `set` 으로 고치려면 다른 모양으로 보내야 했다. `set`·`list`·`get` 을
 * v3/v4 에서 v5 로 옮긴 근거는 tests/Integration/CalendarTest.php 의 실기기 결과다
 * (CONTRIBUTING.md › Registry dumps).
 *
 * v6 으로 올리지 않는다. v6 은 v5 에 선택 키 둘(`invite_mail_info`, `notify_suppress`)을 더한
 * 것뿐이고, v6 이 없는 Calendar 3.0 설치본도 있다(2026년 12월 전까지 저장소에 있던 레지스트리
 * 덤프가 그랬다).
 *
 * `search`·`reply` 는 v1 에만 있고, `set_attach` 는 v2·v3 에만 있다.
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

    // Calendar 핸들러는 값을 JSON 으로 읽는다. Api::QUOTE_STRINGS 참고.
    const QUOTE_STRINGS = true;

    protected array $methods = [
        'create' => 5,
        'set' => 5,
        'list' => 5,
        'get' => 5,
        'delete' => 5,

        // v5 에만 있다. 반복 일정의 한 회차 수정, 초대받은 사람 쪽 사본 수정, 회차 제외,
        // 개인 표시 여부(is_visible).
        'subevent_set' => 5,
        'invite_event_set' => 5,
        'invite_subevent_set' => 5,
        'set_exdate' => 5,
        'set_personal_property' => 5,

        // 옛 세대에만 있는 메서드.
        'search' => 1,
        'reply' => 1,
        'set_attach' => 3,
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
