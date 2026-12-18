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
            ['api' => 'SYNO.Cal.Cal', 'version' => 5, 'method' => 'delete', 'params' => ['cal_id' => '/admin/home/', '_sid' => 'SID123']],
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
}
