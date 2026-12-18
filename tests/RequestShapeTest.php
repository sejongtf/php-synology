<?php

declare(strict_types=1);

namespace Sejongtf\Synology\Tests;

use BadMethodCallException;
use PHPUnit\Framework\TestCase;
use Sejongtf\Synology\Services\Calendar\Api\Cal;
use Sejongtf\Synology\Services\Calendar\Api\Event;
use Sejongtf\Synology\Services\Chat\Api\External;
use Sejongtf\Synology\Services\MailPlusServer\Api\Util;
use Sejongtf\Synology\Services\Personal\Api\Profile\Photo;
use Sejongtf\Synology\Tests\Fixtures\FakeConnection;
use Sejongtf\Synology\Tests\Fixtures\FakeResponse;

/**
 * 실제로 나가는 요청의 모양을 고정한다.
 *
 * 여기 있는 것들은 전부 한 번 틀렸던 자리다 — DSM 이 조용히 거부하거나
 * 인증 없이 요청이 나가버려서 단위 테스트로는 안 잡히던 종류다.
 */
class RequestShapeTest extends TestCase
{

    public function test_profile_photo_attaches_the_session_id(): void
    {
        $client = new FakeConnection(FakeResponse::binary());
        (new Photo($client))->get(42);

        $this->assertSame('SID123', $client->lastCall()['params']['_sid']);
    }

    public function test_list_user_group_sends_its_own_method_name(): void
    {
        $client = new FakeConnection;
        (new Util($client))->list_user_group(1, type: 'user');

        $call = $client->lastCall();

        // 복붙으로 'list_user' 를 보내고 있었다.
        $this->assertSame('list_user_group', $call['method']);
        $this->assertSame('user', $call['params']['type']);
    }

    public function test_list_user_group_omits_an_empty_type(): void
    {
        $client = new FakeConnection;
        (new Util($client))->list_user_group(1);

        $this->assertArrayNotHasKey('type', $client->lastCall()['params']);
    }

    public function test_magic_call_does_not_reach_non_public_methods(): void
    {
        $external = new External(new FakeConnection);

        // send()/isUrl() 은 private 이다. __call 이 이걸 넘겨주면 가시성을 우회하게 된다.
        $this->expectException(BadMethodCallException::class);

        $external->send('incoming', []);
    }

    /**
     * 둘 다 응답을 버리고 있었다(Cal 은 return 누락, Event 는 void). 다른 서비스의
     * delete 처럼 data 를 돌려줘야 호출한 쪽이 실패(null)를 볼 수 있다.
     */
    public function test_calendar_delete_returns_the_response_data(): void
    {
        $client = new FakeConnection(FakeResponse::json(['deleted' => true]));

        $this->assertSame(['deleted' => true], (new Cal($client))->delete('/admin/home/'));
        $this->assertSame(
            ['api' => 'SYNO.Cal.Cal', 'version' => 5, 'method' => 'delete', 'params' => ['cal_id' => '"\\/admin\\/home\\/"', '_sid' => 'SID123']],
            $client->lastCall(),
        );

        $this->assertSame(['deleted' => true], (new Event($client))->delete(42));
        $this->assertSame(
            ['api' => 'SYNO.Cal.Event', 'version' => 5, 'method' => 'delete', 'params' => ['evt_id' => 42, '_sid' => 'SID123']],
            $client->lastCall(),
        );
    }

    public function test_calendar_delete_returns_null_on_a_dsm_error(): void
    {
        $client = new FakeConnection(FakeResponse::error(['code' => 9005]));

        $this->assertNull((new Cal($client))->delete('/admin/home/'));
        $this->assertNull((new Event($client))->delete(42));
    }

    /**
     * 예전에는 "not implemented" 를 던졌다. 이제 __call 로 v5 set 이 나간다.
     */
    public function test_calendar_set_goes_out_as_v5(): void
    {
        $client = new FakeConnection;
        (new Cal($client))->set(['cal_id' => '/admin/home/', 'cal_displayname' => '팀']);

        $call = $client->lastCall();

        $this->assertSame(['SYNO.Cal.Cal', 5, 'set'], [$call['api'], $call['version'], $call['method']]);
        $this->assertSame('"팀"', $call['params']['cal_displayname']);
    }

    /**
     * 일정 CRUD 와 v5 전용 메서드는 모두 v5 로 나간다. set·list·get 은 v3/v4(필드 이름이 다른
     * 옛 세대)에 고정돼 있다가 실기기 결과를 보고 옮겼다 — 특히 v4 get 은 3.0 에서 121 로
     * 실패했다. 하나라도 옛 버전으로 돌아가면 같은 일정을 두 모양으로 보내야 한다.
     */
    public function test_event_methods_go_out_as_v5(): void
    {
        $client = new FakeConnection;
        $event = new Event($client);

        foreach (['create', 'set', 'list', 'get', 'subevent_set', 'invite_event_set', 'invite_subevent_set', 'set_exdate', 'set_personal_property'] as $method) {
            $event->{$method}(['evt_id' => 42]);

            $this->assertSame([$method, 5], [$client->lastCall()['method'], $client->lastCall()['version']], $method);
        }
    }

    /**
     * Calendar 핸들러는 값을 JSON 으로 읽어서 날것의 빈 문자열(`color=`)을 9009 로 거절한다
     * (실측). Calendar API 에서는 문자열도 인용하고, 숫자·bool·배열은 지금처럼 다룬다.
     */
    public function test_calendar_quotes_string_params_but_not_the_sid(): void
    {
        $client = new FakeConnection;
        (new Event($client))->set([
            'summary' => '테스트 "일정"',
            'color' => '',
            'dtstart' => 1797566400,
            'is_all_day' => false,
            'participant' => [],
            'location_info' => ['name' => '회사'],
        ]);

        $this->assertSame([
            'summary' => '"테스트 \\"일정\\""',
            'color' => '""',
            'dtstart' => 1797566400,
            'is_all_day' => false,
            'participant' => '[]',
            'location_info' => '{"name":"회사"}',
            '_sid' => 'SID123',
        ], $client->lastCall()['params']);
    }

    /**
     * 다른 서비스는 문자열을 날것으로 보낸다. 그쪽은 실기기에서 그게 맞다고 확인했다.
     */
    public function test_other_services_keep_strings_raw(): void
    {
        $client = new FakeConnection;
        (new Util($client))->list_user_group(1, type: 'user');

        $this->assertSame('user', $client->lastCall()['params']['type']);
    }

    /**
     * 코드젠이 Calendar 에 새 클래스를 만들면 QUOTE_STRINGS 를 달지 않는다. 여기서 잡는다.
     */
    public function test_every_calendar_api_and_only_those_quote_strings(): void
    {
        foreach (glob(__DIR__.'/../src/Services/*/Api/{,*/}*.php', GLOB_BRACE) as $file) {
            $relative = substr($file, strlen(__DIR__.'/../src/'), -4);
            $class = 'Sejongtf\\Synology\\'.str_replace('/', '\\', $relative);

            $this->assertSame(
                str_starts_with($class::API_NAME, 'SYNO.Cal.'),
                $class::QUOTE_STRINGS,
                $class.' ('.$class::API_NAME.')',
            );
        }
    }
}
