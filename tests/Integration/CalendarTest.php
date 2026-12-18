<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Tests\Integration;

use Sejongtf\Synology\Message\Response;
use Sejongtf\Synology\Services\Calendar\Api\Event;
use Sejongtf\Synology\Services\Calendar\Calendar;
use Sejongtf\Synology\Services\Calendar\CalendarException;
use Sejongtf\Synology\Synology;

/**
 * Calendar 패키지(3.0.x)를 정적 분석해 정리한 사양 가운데 실기기로만 확인할 수 있는 것.
 *
 * 가장 큰 질문은 Event 의 버전 고정이다. `set`·`list` 는 v3, `get` 은 v4 — 필드 이름이 다른
 * 옛 세대 — 에 고정돼 있고 `create`·`delete` 는 v5 다. 핀을 v5 로 옮길지는 여기서
 * v5 가 기대대로 동작하는지, 옛 버전이 아직 응답하는지를 보고 정한다.
 *
 * **읽기 전용이다.** 캘린더·일정·할 일을 만들거나 고치거나 지우지 않는다. 쓰기가 필요한
 * 질문(반복이 아닌 일정에 repeat_setting 이 필요한가, delete 응답에 data 가 오는가)은
 * 시험용 캘린더에서 손으로 확인한다.
 *
 * 판정은 success 가 아니라 **결과가 실제로 좁아졌는지**로 한다. 판정할 데이터가 없으면
 * 건너뛴다.
 */
class CalendarTest extends IntegrationTestCase
{
    private const YEAR = 365 * 86400;

    /**
     * 테스트마다 로그인하지 않도록 이 클래스 안에서는 클라이언트 하나를 같이 쓴다.
     * OTP 코드는 한 번만 쓸 수 있어서, 매번 로그인하면 두 번째부터 실패한다.
     */
    private static ?Synology $shared = null;

    protected function synology(): Synology
    {
        return self::$shared ??= parent::synology();
    }

    public static function tearDownAfterClass(): void
    {
        self::$shared = null;
    }

    /**
     * cal_type 이 실제로 거르는지. 거르지 못하면 event 목록에 할 일 캘린더가 섞여 나온다.
     */
    public function test_cal_v5_list_narrows_by_type(): void
    {
        $cal = $this->calendar()->cal;

        $all = $this->items($this->ok($cal->raw('list', params: ['cal_type' => 'all']), 'Cal v5 list(all)'));
        $events = $this->items($this->ok($cal->raw('list', params: ['cal_type' => 'event']), 'Cal v5 list(event)'));
        $todos = $this->items($this->ok($cal->raw('list', params: ['cal_type' => 'todo']), 'Cal v5 list(todo)'));

        $this->report(sprintf('Cal v5 list: all %d / event %d / todo %d', count($all), count($events), count($todos)));

        if ($events === [] || $todos === []) {
            $this->markTestSkipped('일정 캘린더와 할 일 캘린더가 둘 다 있어야 거름 여부를 판정할 수 있습니다.');
        }

        $this->assertSame(['event'], array_values(array_unique(array_column($events, 'cal_type'))), 'event 목록에 다른 종류가 섞였습니다.');
        $this->assertSame(['todo'], array_values(array_unique(array_column($todos, 'cal_type'))), 'todo 목록에 다른 종류가 섞였습니다.');
        $this->assertLessThan(count($all), count($events));
        $this->assertLessThan(count($all), count($todos));

        // 공개 메서드도 같은 것을 돌려준다.
        $this->assertSame($this->ok($cal->raw('list', params: ['cal_type' => 'event']), 'Cal v5 list(event)'), $cal->list('event'));
    }

    /**
     * 핀을 v5 로 옮긴다면 기댈 호출. 기간이 무시되면 가장 이른 일정보다 앞선 하루를 물어도
     * 전부 온다. (1970년 같은 아주 작은 값은 IsValidTime 에 걸려 다른 이유로 실패할 수 있어
     * 쓰지 않는다.)
     */
    public function test_event_v5_list_narrows_by_time_range(): void
    {
        [$calIds, $wide, $shape] = $this->wideEvents();
        $event = $this->event();

        $this->report(sprintf('Event v5 list: 캘린더 %d개, 5년 전–2년 뒤 %d개 (응답 모양 %s)', count($calIds), count($wide), $shape));

        $earliest = min(array_map(fn (array $e) => (int) $e['dtstart'], $wide));
        $before = $this->items($this->ok($event->raw('list', 5, [
            'cal_id_list' => $calIds,
            'start' => $earliest - 2 * 86400,
            'end' => $earliest - 86400,
        ]), 'Event v5 list(가장 이른 일정 전날)'));

        $this->assertLessThan(count($wide), count($before), '가장 이른 일정보다 앞선 하루를 물어도 같은 수가 왔습니다. start/end 가 무시된 것입니다.');

        // 일정 하나의 시작 시각만 덮는 창에는 그 일정이 나와야 한다.
        $one = $wide[0];
        $around = $this->items($this->ok($event->raw('list', 5, [
            'cal_id_list' => $calIds,
            'start' => (int) $one['dtstart'] - 60,
            'end' => (int) $one['dtstart'] + 60,
        ]), 'Event v5 list(한 일정 주변)'));

        $this->assertContains($one['evt_id'], array_column($around, 'evt_id'), '한 일정의 시작 시각을 덮는 창에 그 일정이 없습니다.');
        $this->report(sprintf('기간 거름 OK (가장 이른 일정 전날 %d개, 한 일정 주변 %d개)', count($before), count($around)));

        // v6 은 v5 에 선택 키 둘(invite_mail_info, notify_suppress)을 더한 것이라 결과가 같아야 한다.
        $v6 = $event->raw('list', 6, [
            'cal_id_list' => $calIds,
            'start' => time() - 5 * self::YEAR,
            'end' => time() + 2 * self::YEAR,
        ]);

        $this->report('Event v6 list: '.($v6?->success()
            ? sprintf('%d개 (v5 와 %s)', count($this->items($v6->data() ?? [])), count($this->items($v6->data() ?? [])) === count($wide) ? '같음' : '다름')
            : $this->outcome($v6)));
    }

    public function test_event_v5_get_by_evt_id_and_by_ical_uid(): void
    {
        [, $wide] = $this->wideEvents();
        $event = $this->event();

        // 반복 일정은 회차 키가 따로 필요할 수 있어 반복이 아닌 것을 먼저 고른다.
        $one = current(array_filter($wide, fn (array $e) => empty($e['is_repeat_evt']))) ?: $wide[0];
        $extra = empty($one['is_repeat_evt']) || ! isset($one['recurrence_id']) ? [] : ['recurrence_id' => $one['recurrence_id']];

        $byId = $this->single($this->ok($event->raw('get', 5, ['evt_id' => $one['evt_id']] + $extra), 'Event v5 get(evt_id)'));

        $this->assertEquals($one['evt_id'], $byId['evt_id'] ?? null, 'evt_id 로 가져온 일정이 다른 일정입니다.');
        $this->report('Event v5 get(evt_id) OK — 키: '.implode(', ', array_slice(array_keys($byId), 0, 12)).' …');

        if (! isset($one['ical_uid'], $one['cal_id'])) {
            $this->report('목록 항목에 ical_uid/cal_id 가 없어 두 번째 방식은 건너뜀');

            return;
        }

        $r = $event->raw('get', 5, ['ical_uid' => $one['ical_uid'], 'cal_id' => $one['cal_id']] + $extra);
        $this->report('Event v5 get(ical_uid + cal_id): '.($r?->success()
            ? (($this->single($r->data() ?? [])['evt_id'] ?? null) == $one['evt_id'] ? '같은 일정' : '다른 일정이 왔다')
            : $this->outcome($r)));
    }

    /**
     * 지금 이 패키지가 실제로 쓰는 버전. 막혔다면(102/103/104, 9016 deprecate_api) 핀을
     * 옮겨야 하고, 파라미터 오류(114/120, 9009)면 버전은 살아 있는 것이다.
     *
     * 옛 세대의 키는 2.4.8 스키마에서 읽은 것이라 시각 형식이 확인되지 않았다. 그래서
     * 판정만 보고하고 결과를 단정하지 않는다.
     */
    public function test_legacy_event_versions_still_answer(): void
    {
        $registry = $this->synology()->discover('SYNO.Cal.Event');
        $this->report(sprintf(
            'SYNO.Cal.Event 광고 버전: %s–%s',
            $registry->minVersion('SYNO.Cal.Event') ?? '?',
            $registry->maxVersion('SYNO.Cal.Event') ?? '?',
        ));

        [$calIds, $wide] = $this->wideEvents();
        $event = $this->event();
        $one = $wide[0];

        $v3 = $event->raw('list', 3, [
            'cal_id_list' => $calIds,
            'cal_id' => $calIds[0],
            'list_repeat' => true,
            'start' => time() - 5 * self::YEAR,
            'end' => time() + 2 * self::YEAR,
        ]);
        $v4 = $event->raw('get', 4, ['evt_id' => $one['evt_id'], 'cal_id' => $one['cal_id'] ?? $calIds[0]]);

        $this->report('Event v3 list: '.$this->outcome($v3));
        $this->report('Event v4 get : '.$this->outcome($v4));

        if ($v3?->success()) {
            $legacy = array_column($this->items($v3->data() ?? []), 'evt_id');
            $current = array_column($wide, 'evt_id');
            $this->report(sprintf(
                'v3 와 v5 의 evt_id: v3 %d개, v5 %d개, 공통 %d개',
                count(array_unique($legacy)),
                count(array_unique($current)),
                count(array_intersect(array_unique($legacy), array_unique($current))),
            ));
        }

        // 둘 다 DSM 봉투(success 또는 error.code)로 답했는지만 확인한다.
        foreach (['v3 list' => $v3, 'v4 get' => $v4] as $what => $r) {
            $this->assertTrue($r !== null && ($r->success() || $r->errorCode() !== null), "{$what}: DSM 봉투가 아닌 응답입니다.");
        }
    }

    /**
     * 필수 키가 빠졌을 때 무슨 코드가 오는지(9009 인지 114/120 인지), 그리고 그게
     * CalendarException 으로 바뀌는지.
     */
    public function test_a_missing_required_key_is_rejected(): void
    {
        $response = $this->event()->raw('get', 5, []);

        $this->assertNotNull($response);
        $this->assertFalse($response->success(), '키 없이 get 이 성공했습니다. 서버가 필수 키를 검사하지 않는다는 뜻입니다.');
        $this->report('키 없는 Event v5 get: '.$this->outcome($response));

        try {
            $response->throw();
            $this->fail('실패 응답인데 throw() 가 예외를 던지지 않았습니다.');
        } catch (CalendarException $e) {
            $this->report('→ '.$e->getMessage());
        }
    }

    /**
     * filter_complete 가 실제로 거르면 yes 와 no 가 all 을 나눈다. 무시되면 둘 다 all 과 같아
     * 합이 두 배가 된다. filter_due 는 값을 몰라 보고만 한다.
     */
    public function test_todo_v5_list_filters_narrow_the_result(): void
    {
        $todo = $this->calendar()->todo;
        $count = fn (array $params): int => count($this->items(
            $this->ok($todo->raw('list', params: $params), 'Todo v5 list '.json_encode($params)),
        ));

        $all = $count(['filter_complete' => 'all']);

        if ($all === 0) {
            $this->markTestSkipped('할 일이 없어 판정할 수 없습니다.');
        }

        $done = $count(['filter_complete' => 'yes']);
        $open = $count(['filter_complete' => 'no']);

        $this->report(sprintf('Todo v5 list filter_complete: all %d / yes %d / no %d (필터 없음 %d)', $all, $done, $open, $count([])));
        $this->assertSame($all, $done + $open, '완료·미완료가 전체를 나누지 않습니다. 필터 값이 무시됐거나 값 이름이 다릅니다.');

        // filter_due 는 받는 값이 확인되지 않았다. 'all' 은 되지만 'yes' 만 보내면 9009 다(실측).
        // 기준 시각 `due` 와 짝인지, 값 이름이 다른지 알아보려고 후보를 보내 보고 결과만 남긴다.
        // 이 패키지가 기대는 값이 아니므로 실패해도 테스트를 떨어뜨리지 않는다.
        $due = time() + self::YEAR;

        foreach ([
            ['filter_due' => 'all'],
            ['filter_due' => 'yes'],
            ['filter_due' => 'yes', 'due' => $due],
            ['filter_due' => 'no', 'due' => $due],
            ['filter_due' => true],
            ['filter_due' => true, 'due' => $due],
            ['due' => $due],
        ] as $params) {
            $r = $todo->raw('list', params: $params);
            $this->report(sprintf(
                'Todo v5 list %s: %s',
                json_encode($params),
                $r?->success() ? count($this->items($r->data() ?? [])).'개' : $this->outcome($r),
            ));
        }

        $counted = $todo->raw('count_todo', params: ['filter_complete' => 'all']);
        $this->report('Todo v5 count_todo: '.($counted?->success() ? json_encode($counted->data(), JSON_UNESCAPED_UNICODE) : $this->outcome($counted)));

        $v6 = $todo->raw('list', 6, ['filter_complete' => 'all']);
        $this->report('Todo v6 list: '.($v6?->success() ? count($this->items($v6->data() ?? [])).'개' : $this->outcome($v6)));
    }

    public function test_setting_timezone_and_contact_reads(): void
    {
        $calendar = $this->calendar();

        $settings = $this->ok($calendar->setting->raw('get'), 'Setting v5 get');
        $expected = ['date_format', 'time_format', 'time_zone', 'week_start_day', 'default_view'];
        $this->assertSame([], array_values(array_diff($expected, array_keys($settings))), 'Setting v5 get 에 기대한 키가 없습니다.');
        $this->report('Setting v5 get 키: '.implode(', ', array_keys($settings)));

        $zones = $this->ok($calendar->timezone->raw('list'), 'Timezone v5 list');
        $list = $this->items($zones);
        $this->assertNotEmpty($list, 'Timezone v5 list 가 비었습니다.');
        $this->assertArrayHasKey('tzid', $list[0]);

        $tzids = array_column($list, 'tzid');
        $this->report(sprintf(
            'Timezone v5 list: %d개, 설정의 time_zone(%s) %s',
            count($list),
            $settings['time_zone'] ?? '?',
            in_array($settings['time_zone'] ?? null, $tzids, true) ? '포함' : '없음',
        ));

        $contacts = $this->items($this->ok($calendar->contact->raw('list'), 'Contact v1 list'));
        $dsmOnly = $this->items($this->ok($calendar->contact->raw('list', params: ['list_dsm_only' => true]), 'Contact v1 list(dsm_only)'));

        $this->assertLessThanOrEqual(count($contacts), count($dsmOnly), 'list_dsm_only 가 오히려 더 많이 돌려줬습니다.');
        $this->report(sprintf('Contact v1 list: 전체 %d / DSM 사용자만 %d', count($contacts), count($dsmOnly)));
    }

    // --- 도우미 --------------------------------------------------------------

    private function calendar(): Calendar
    {
        return $this->synology()->calendar;
    }

    private function event(): Event
    {
        return $this->calendar()->event;
    }

    /**
     * 일정 캘린더 전부에서 5년 전–2년 뒤의 일정을 v5 로 가져온다. 없으면 건너뛴다.
     *
     * @return array{0: list<string>, 1: list<array<string, mixed>>, 2: string}
     */
    private function wideEvents(): array
    {
        $calendars = $this->items($this->ok($this->calendar()->cal->raw('list', params: ['cal_type' => 'event']), 'Cal v5 list(event)'));
        $calIds = array_values(array_filter(array_column($calendars, 'cal_id')));

        if ($calIds === []) {
            $this->markTestSkipped('일정 캘린더가 없습니다.');
        }

        $data = $this->ok($this->event()->raw('list', 5, [
            'cal_id_list' => $calIds,
            'start' => time() - 5 * self::YEAR,
            'end' => time() + 2 * self::YEAR,
        ]), 'Event v5 list');
        $events = $this->items($data, $shape);

        if ($events === []) {
            $this->markTestSkipped('5년 전–2년 뒤에 일정이 없어 판정할 수 없습니다.');
        }

        return [$calIds, $events, $shape];
    }

    /**
     * 성공을 요구하고 data 를 돌려준다. 실패면 코드와 설명을 담아 실패시킨다.
     *
     * @return array<mixed>
     */
    private function ok(?Response $response, string $what): array
    {
        $this->assertNotNull($response, "{$what}: 응답이 없습니다.");
        $this->assertTrue($response->success(), "{$what} 실패: ".$this->outcome($response));

        return $response->data() ?? [];
    }

    /**
     * 응답 하나를 사람이 읽을 판정으로.
     */
    private function outcome(?Response $response): string
    {
        if ($response === null) {
            return '응답 없음';
        }

        if ($response->success()) {
            return 'success';
        }

        $code = (int) $response->errorCode();

        return sprintf('code %d (%s) → %s', $code, CalendarException::describe($code), match (true) {
            in_array($code, [102, 103, 104, 9016], true) => '버전·메서드가 막혔다',
            in_array($code, [101, 114, 120, 9009], true) => '버전은 살아 있고 파라미터가 맞지 않는다',
            default => '기타',
        });
    }

    /**
     * 목록 응답에서 항목 배열을 꺼낸다.
     *
     * 응답 모양은 확인되지 않았으므로 몇 가지를 받아 준다: 그대로 리스트, `{list: [...]}` 같은
     * 한 겹 감싼 것, 캘린더별로 묶은 `{cal_id: [...]}`. 어느 쪽이었는지는 `$shape` 로 알린다.
     *
     * @param  array<mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function items(array $data, ?string &$shape = null): array
    {
        if (array_is_list($data)) {
            $shape = 'list';

            return $data;
        }

        foreach (['list', 'events', 'event', 'tasks', 'todos', 'calendars'] as $key) {
            if (isset($data[$key]) && is_array($data[$key]) && array_is_list($data[$key])) {
                $shape = "{{$key}: [...]}";

                return $data[$key];
            }
        }

        if (array_filter($data, fn ($v) => ! is_array($v) || ! array_is_list($v)) === []) {
            $shape = '{cal_id: [...]}';

            return array_merge(...array_values($data));
        }

        $shape = '알 수 없음: '.implode(', ', array_keys($data));

        return [];
    }

    /**
     * get 응답에서 일정 하나를 꺼낸다. 그대로 오거나, 한 겹 감싸이거나, 길이 1 리스트로 온다.
     *
     * @param  array<mixed>  $data
     * @return array<string, mixed>
     */
    private function single(array $data): array
    {
        if (isset($data['evt_id'])) {
            return $data;
        }

        foreach ($data as $value) {
            if (is_array($value) && isset($value['evt_id'])) {
                return $value;
            }
        }

        return [];
    }
}
