<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Tests\Integration;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Http\AccessToken;
use Flarum\Post\CommentPost;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\EmailToken;
use Flarum\User\User;
use HuseyinFiliz\Guest\Console\PruneGuestsCommand;
use HuseyinFiliz\Guest\GuestService;
use Illuminate\Cache\RateLimiter;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class GuestModeTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('huseyinfiliz-guest');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                [
                    'id' => 3,
                    'username' => 'Guest1234',
                    'email' => 'real-guest-name@example.com',
                    'is_email_confirmed' => 1,
                    'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
                    'is_guest' => 0,
                ],
                [
                    'id' => 4,
                    'username' => 'TempGuest',
                    'email' => 'tempguest.abcd1234@guest.invalid',
                    'is_email_confirmed' => 1,
                    'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
                    'is_guest' => 1,
                ],
            ],
            Discussion::class => [
                [
                    'id' => 1,
                    'title' => 'Seed Discussion',
                    'slug' => 'seed-discussion',
                    'created_at' => '2026-01-01 10:00:00',
                    'last_posted_at' => '2026-01-01 10:00:00',
                    'user_id' => 2,
                    'first_post_id' => 1,
                    'last_post_id' => 1,
                    'last_post_number' => 1,
                    'comment_count' => 1,
                    'participant_count' => 1,
                    'is_private' => false,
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
                ],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        $limiter = $this->app()->getContainer()->make(RateLimiter::class);
        foreach (['127.0.0.1', '198.51.100.25', '198.51.100.26'] as $ip) {
            $limiter->clear('huseyinfiliz-guest:login:'.sha1($ip));
            $limiter->clear('huseyinfiliz-guest:convert:'.sha1($ip));
        }

        parent::tearDown();
    }

    public function testGuestLoginCreatesDistinctAccountsAndDisablesEmails(): void
    {
        $this->setting('allow_sign_up', '1');
        $this->setting(GuestService::SETTING_MAX_POSTS, '4');

        $req1 = $this->request('POST', '/api/guest/login', ['json' => []])
            ->withAttribute('bypassCsrfToken', true)
            ->withAttribute('ipAddress', '198.51.100.25');
        $res1 = $this->send($req1);
        $this->assertSame(201, $res1->getStatusCode());
        $data1 = json_decode((string) $res1->getBody(), true);

        $req2 = $this->request('POST', '/api/guest/login', ['json' => []])
            ->withAttribute('bypassCsrfToken', true)
            ->withAttribute('ipAddress', '198.51.100.25');
        $res2 = $this->send($req2);
        $this->assertSame(201, $res2->getStatusCode());
        $data2 = json_decode((string) $res2->getBody(), true);

        $this->assertNotSame($data1['userId'], $data2['userId']);
        $this->assertSame(4, $data1['maxPosts']);
        $this->assertSame(4, $data1['remainingPosts']);

        $guest = User::findOrFail($data1['userId']);
        $this->assertTrue((bool) $guest->getAttribute('is_guest'));
        $this->assertTrue($guest->is_email_confirmed);
        $this->assertStringEndsWith('@guest.invalid', $guest->email);

        foreach ($guest->preferences as $key => $value) {
            if (is_string($key) && preg_match('/^notify_.*_email$/', $key) === 1) {
                $this->assertFalse((bool) $value, "Expected {$key} to be disabled for guest accounts.");
            }
        }
    }

    public function testGuestLoginDisabledWhenSignUpClosed(): void
    {
        $this->setting('allow_sign_up', '0');

        $forumRes = $this->send($this->request('GET', '/api'));
        $forumData = json_decode((string) $forumRes->getBody(), true);
        $this->assertFalse($forumData['data']['attributes']['canGuestLogin']);

        $loginRes = $this->send(
            $this->request('POST', '/api/guest/login', ['json' => []])
                ->withAttribute('bypassCsrfToken', true)
        );
        $this->assertSame(403, $loginRes->getStatusCode());
    }

    public function testGuestLoginRateLimiting(): void
    {
        $this->setting('allow_sign_up', '1');
        $this->setting(GuestService::SETTING_RATE_LIMIT_MAX, '2');
        $this->setting(GuestService::SETTING_RATE_LIMIT_WINDOW, '60');

        for ($i = 0; $i < 2; $i++) {
            $res = $this->send(
                $this->request('POST', '/api/guest/login', ['json' => []])
                    ->withAttribute('bypassCsrfToken', true)
                    ->withAttribute('ipAddress', '198.51.100.26')
            );
            $this->assertSame(201, $res->getStatusCode());
        }

        $blocked = $this->send(
            $this->request('POST', '/api/guest/login', ['json' => []])
                ->withAttribute('bypassCsrfToken', true)
                ->withAttribute('ipAddress', '198.51.100.26')
        );
        $this->assertSame(429, $blocked->getStatusCode());
    }

    public function testGuestCannotLogInWithPassword(): void
    {
        $res = $this->send($this->request('POST', '/api/token', [
            'json' => [
                'identification' => 'TempGuest',
                'password' => 'password',
            ],
        ]));

        $this->assertSame(401, $res->getStatusCode());
    }

    public function testGuestPostLimitAllowsEditingAndIgnoresNormalUserWithGuestPrefix(): void
    {
        $this->setting(GuestService::SETTING_MAX_POSTS, '2');

        // Create discussion (post #1)
        $discRes = $this->send(
            $this->request('POST', '/api/discussions', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'title' => 'Guest Discussion',
                            'content' => 'First guest post',
                        ],
                    ],
                ],
            ])->withAttribute('bypassThrottling', true)
        );
        $this->assertSame(201, $discRes->getStatusCode());
        $discBody = json_decode((string) $discRes->getBody(), true);
        $firstPostId = $discBody['data']['relationships']['firstPost']['data']['id'];

        // Reply (post #2)
        $replyRes = $this->send(
            $this->request('POST', '/api/posts', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'attributes' => ['content' => 'Second guest post'],
                        'relationships' => [
                            'discussion' => ['data' => ['type' => 'discussions', 'id' => '1']],
                        ],
                    ],
                ],
            ])->withAttribute('bypassThrottling', true)
        );
        $this->assertSame(201, $replyRes->getStatusCode());

        // 3rd post blocked
        $blockedReply = $this->send(
            $this->request('POST', '/api/posts', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'attributes' => ['content' => 'Third blocked post'],
                        'relationships' => [
                            'discussion' => ['data' => ['type' => 'discussions', 'id' => '1']],
                        ],
                    ],
                ],
            ])->withAttribute('bypassThrottling', true)
        );
        $this->assertSame(422, $blockedReply->getStatusCode());

        $blockedDisc = $this->send(
            $this->request('POST', '/api/discussions', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'title' => 'Blocked Guest Discussion',
                            'content' => 'Should be rejected',
                        ],
                    ],
                ],
            ])->withAttribute('bypassThrottling', true)
        );
        $this->assertSame(422, $blockedDisc->getStatusCode());

        // Editing existing post still allowed
        $editRes = $this->send(
            $this->request('PATCH', "/api/posts/{$firstPostId}", [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'type' => 'posts',
                        'id' => $firstPostId,
                        'attributes' => ['content' => 'Edited guest post'],
                    ],
                ],
            ])->withAttribute('bypassThrottling', true)
        );
        $this->assertSame(200, $editRes->getStatusCode());

        // Regular member named Guest1234 is unaffected by guest limit
        for ($i = 0; $i < 3; $i++) {
            $memberReply = $this->send(
                $this->request('POST', '/api/posts', [
                    'authenticatedAs' => 3,
                    'json' => [
                        'data' => [
                            'attributes' => ['content' => "Normal user post {$i}"],
                            'relationships' => [
                                'discussion' => ['data' => ['type' => 'discussions', 'id' => '1']],
                            ],
                        ],
                    ],
                ])->withAttribute('bypassThrottling', true)
            );
            $this->assertSame(201, $memberReply->getStatusCode());
        }
    }

    public function testAllowDiscussionsToggleRestrictsGuestsToReplies(): void
    {
        $this->setting(GuestService::SETTING_ALLOW_DISCUSSIONS, '0');

        $discRes = $this->send($this->request('POST', '/api/discussions', [
            'authenticatedAs' => 4,
            'json' => [
                'data' => [
                    'attributes' => [
                        'title' => 'Disallowed Guest Topic',
                        'content' => 'Body',
                    ],
                ],
            ],
        ]));
        $this->assertSame(403, $discRes->getStatusCode());

        $replyRes = $this->send($this->request('POST', '/api/posts', [
            'authenticatedAs' => 4,
            'json' => [
                'data' => [
                    'attributes' => ['content' => 'Allowed guest reply'],
                    'relationships' => [
                        'discussion' => ['data' => ['type' => 'discussions', 'id' => '1']],
                    ],
                ],
            ],
        ]));
        $this->assertSame(201, $replyRes->getStatusCode());
    }

    public function testGuestCannotMutateCredentialsOrReEnableEmailNotifications(): void
    {
        $this->setting('allow_sign_up', '1');

        $emailChange = $this->send($this->request('PATCH', '/api/users/4', [
            'authenticatedAs' => 4,
            'json' => [
                'data' => [
                    'type' => 'users',
                    'id' => '4',
                    'attributes' => ['email' => 'hijack@example.com'],
                ],
            ],
        ]));
        $this->assertContains($emailChange->getStatusCode(), [401, 403]);

        $prefRes = $this->send($this->request('PATCH', '/api/users/4', [
            'authenticatedAs' => 4,
            'json' => [
                'data' => [
                    'type' => 'users',
                    'id' => '4',
                    'attributes' => [
                        'preferences' => ['notify_postMentioned_email' => true],
                    ],
                ],
            ],
        ]));
        $this->assertSame(200, $prefRes->getStatusCode());

        $guest = User::findOrFail(4);
        $this->assertFalse((bool) $guest->getPreference('notify_postMentioned_email'));
    }

    public function testConvertGuestAccountPreservesPostsAndRequiresEmailConfirmation(): void
    {
        $this->setting('allow_sign_up', '1');
        $this->setting(GuestService::SETTING_MAX_POSTS, '1');
        $this->setting(GuestService::SETTING_ALLOW_CONVERSION, '1');

        $reply = $this->send($this->request('POST', '/api/posts', [
            'authenticatedAs' => 4,
            'json' => [
                'data' => [
                    'attributes' => ['content' => 'Post before converting'],
                    'relationships' => [
                        'discussion' => ['data' => ['type' => 'discussions', 'id' => '1']],
                    ],
                ],
            ],
        ]));
        $this->assertSame(201, $reply->getStatusCode());

        $reserved = $this->send($this->request('POST', '/api/guest/convert', [
            'authenticatedAs' => 4,
            'json' => [
                'username' => 'ConvertedUser',
                'email' => 'fake@guest.invalid',
                'password' => 'StrongPass123!',
            ],
        ]));
        $this->assertSame(422, $reserved->getStatusCode());

        $converted = $this->send(
            $this->request('POST', '/api/guest/convert', [
                'authenticatedAs' => 4,
                'json' => [
                    'username' => 'ConvertedUser',
                    'email' => 'converted@example.com',
                    'password' => 'StrongPass123!',
                ],
            ])
        );
        $this->assertSame(200, $converted->getStatusCode());

        $user = User::findOrFail(4);
        $this->assertSame('ConvertedUser', $user->username);
        $this->assertSame('converted@example.com', $user->email);
        $this->assertFalse((bool) $user->getAttribute('is_guest'));
        $this->assertFalse($user->is_email_confirmed);
        $this->assertSame(1, Post::where('user_id', 4)->where('type', 'comment')->count());
        $this->assertTrue(EmailToken::where('user_id', 4)->where('email', 'converted@example.com')->exists());
        $this->assertSame(1, AccessToken::where('user_id', 4)->where('type', 'session')->count());

        $loginRes = $this->send(
            $this->request('POST', '/api/token', [
                'json' => [
                    'identification' => 'ConvertedUser',
                    'password' => 'StrongPass123!',
                ],
            ])->withAttribute('bypassCsrfToken', true)
        );
        $this->assertSame(200, $loginRes->getStatusCode());
    }

    public function testAdminCanFilterGuestUsers(): void
    {
        $onlyGuests = $this->send(
            $this->request('GET', '/api/users', ['authenticatedAs' => 1])
                ->withQueryParams(['filter' => ['guest' => '1']])
        );
        $this->assertSame(200, $onlyGuests->getStatusCode());
        $guestData = json_decode((string) $onlyGuests->getBody(), true)['data'];
        $this->assertCount(1, $guestData);
        $this->assertSame('4', $guestData[0]['id']);

        $excludeGuests = $this->send(
            $this->request('GET', '/api/users', ['authenticatedAs' => 1])
                ->withQueryParams(['filter' => ['-guest' => '1']])
        );
        $this->assertSame(200, $excludeGuests->getStatusCode());
        $ids = array_column(json_decode((string) $excludeGuests->getBody(), true)['data'], 'id');
        $this->assertNotContains('4', $ids);
    }

    public function testPruneGuestsCommandModes(): void
    {
        $this->setting(GuestService::SETTING_PRUNE_ENABLED, '0');
        $this->setting(GuestService::SETTING_PRUNE_DAYS, '30');

        $this->app();

        $old = Carbon::now()->subDays(45);

        $idleNoPosts = User::findOrFail(4);
        $idleNoPosts->last_seen_at = $old;
        $idleNoPosts->save();

        $idleWithPost = new User();
        $idleWithPost->username = 'OldGuestWithPost';
        $idleWithPost->email = 'oldguest@guest.invalid';
        $idleWithPost->password = bin2hex(random_bytes(16));
        $idleWithPost->setAttribute('is_guest', true);
        $idleWithPost->activate();
        $idleWithPost->last_seen_at = $old;
        $idleWithPost->save();

        $post = new CommentPost();
        $post->discussion_id = 1;
        $post->user_id = $idleWithPost->id;
        $post->content = '<t><p>Kept post</p></t>';
        $post->created_at = $old;
        $post->save();
        $keptPostId = $post->id;

        $command = $this->app()->getContainer()->make(PruneGuestsCommand::class);

        // --automatic respects disabled setting
        $out = new BufferedOutput();
        $command->run(new ArrayInput(['--automatic' => true]), $out);
        $this->assertNotNull(User::find(4));
        $this->assertNotNull(User::find($idleWithPost->id));

        // --dry-run does not delete
        $out = new BufferedOutput();
        $command->run(new ArrayInput(['--dry-run' => true, '--days' => 30]), $out);
        $this->assertStringContainsString('1 guest account(s)', $out->fetch());
        $this->assertNotNull(User::find(4));

        // Default mode removes only guests without posts
        $out = new BufferedOutput();
        $command->run(new ArrayInput(['--days' => 30]), $out);
        $this->assertNull(User::find(4));
        $this->assertNotNull(User::find($idleWithPost->id));

        // --all deletes inactive guests with posts while keeping the post
        $out = new BufferedOutput();
        $command->run(new ArrayInput(['--days' => 30, '--all' => true]), $out);
        $this->assertNull(User::find($idleWithPost->id));

        $keptPost = Post::findOrFail($keptPostId);
        $this->assertNull($keptPost->user_id);
    }
}
