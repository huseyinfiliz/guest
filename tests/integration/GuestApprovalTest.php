<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Tests\Integration;

use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use HuseyinFiliz\Guest\GuestService;

class GuestApprovalTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-flags');
        $this->extension('flarum-approval');
        $this->extension('huseyinfiliz-guest');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                [
                    'id' => 4,
                    'username' => 'ApprovalGuest',
                    'email' => 'approvalguest.11112222@guest.invalid',
                    'is_email_confirmed' => 1,
                    'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
                    'is_guest' => 1,
                ],
            ],
            Discussion::class => [
                [
                    'id' => 1,
                    'title' => 'Approved Discussion',
                    'slug' => 'approved-discussion',
                    'created_at' => '2026-01-01 10:00:00',
                    'last_posted_at' => '2026-01-01 10:00:00',
                    'user_id' => 2,
                    'first_post_id' => 1,
                    'last_post_id' => 1,
                    'last_post_number' => 1,
                    'comment_count' => 1,
                    'participant_count' => 1,
                    'is_private' => false,
                    'is_approved' => true,
                ],
            ],
            Post::class => [
                [
                    'id' => 1,
                    'discussion_id' => 1,
                    'number' => 1,
                    'created_at' => '2026-01-01 10:00:00',
                    'user_id' => 2,
                    'type' => 'comment',
                    'content' => '<t><p>Seed post</p></t>',
                    'is_private' => false,
                    'is_approved' => true,
                ],
            ],
        ]);
    }

    public function testGuestPostsRequireApprovalWhenEnabled(): void
    {
        $this->setting(GuestService::SETTING_REQUIRE_APPROVAL, '1');

        $discRes = $this->send(
            $this->request('POST', '/api/discussions', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'title' => 'Pending Guest Discussion',
                            'content' => 'Needs approval',
                        ],
                    ],
                ],
            ])->withAttribute('bypassThrottling', true)
        );
        $this->assertSame(201, $discRes->getStatusCode());
        $discData = json_decode((string) $discRes->getBody(), true)['data'];
        $this->assertFalse($discData['attributes']['isApproved']);

        $replyRes = $this->send(
            $this->request('POST', '/api/posts', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'attributes' => ['content' => 'Pending guest reply'],
                        'relationships' => [
                            'discussion' => ['data' => ['type' => 'discussions', 'id' => '1']],
                        ],
                    ],
                ],
            ])->withAttribute('bypassThrottling', true)
        );
        $this->assertSame(201, $replyRes->getStatusCode());
        $replyData = json_decode((string) $replyRes->getBody(), true)['data'];
        $this->assertFalse($replyData['attributes']['isApproved']);
    }
}
