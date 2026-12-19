<?php

namespace ErnestDefoe\MemberDesk\Tests\integration\api;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

/**
 * Member Desk's admin Users page carries core's Create user button (madamov, Discuss d/40368/9):
 * on a forum with sign-ups closed, the admin can still add a member, who shows up in the list,
 * and nobody else can.
 */
class CreateUserTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('ernestdefoe-member-desk');
        $this->setting('allow_sign_up', false);
        $this->prepareDatabase([User::class => [['id' => 2, 'username' => 'member', 'email' => 'member@machine.local', 'is_email_confirmed' => 1]]]);
    }

    private function create(int $as, string $username)
    {
        return $this->send($this->request('POST', '/api/users', [
            'authenticatedAs' => $as,
            'json' => ['data' => ['type' => 'users', 'attributes' => ['username' => $username, 'email' => $username.'@machine.local', 'password' => 'too-obscure-2026']]],
        ]));
    }

    #[Test]
    public function admin_adds_a_member_with_sign_ups_closed(): void
    {
        $this->assertSame(201, $this->create(1, 'added')->getStatusCode());

        $list = json_decode((string) $this->send($this->request('GET', '/api/member-desk/members', ['authenticatedAs' => 1])->withQueryParams(['q' => 'added']))->getBody(), true);
        $this->assertSame(['added'], array_column($list['rows'], 'username'));
    }

    #[Test]
    public function members_cannot_add_members_with_sign_ups_closed(): void
    {
        $this->assertSame(403, $this->create(2, 'sneaky')->getStatusCode());
    }
}
