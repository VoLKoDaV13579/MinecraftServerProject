<?php

namespace Tests\Unit;

use App\Models\AuthMeUser;
use App\Repositories\AuthMeUserRepository;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthMeUserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private AuthMeUserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new AuthMeUserRepository();
    }

    public function test_find_by_username_returns_user(): void
    {
        $user = AuthMeUser::factory()->create(['username' => 'testuser']);

        $found = $this->repository->findByUsername('testuser');

        $this->assertInstanceOf(AuthMeUser::class, $found);
        $this->assertEquals('testuser', $found->username);
    }

    public function test_find_by_username_is_case_insensitive(): void
    {
        $user = AuthMeUser::factory()->create(['username' => 'testuser']);

        $found = $this->repository->findByUsername('TestUser');

        $this->assertInstanceOf(AuthMeUser::class, $found);
        $this->assertEquals('testuser', $found->username);
    }

    public function test_find_by_username_returns_null_if_not_found(): void
    {
        $found = $this->repository->findByUsername('nonexistent');

        $this->assertNull($found);
    }

    public function test_find_by_email_returns_user(): void
    {
        $user = AuthMeUser::factory()->create(['email' => 'test@example.com']);

        $found = $this->repository->findByEmail('test@example.com');

        $this->assertInstanceOf(AuthMeUser::class, $found);
        $this->assertEquals('test@example.com', $found->email);
    }

    public function test_find_by_id_returns_user(): void
    {
        $user = AuthMeUser::factory()->create();

        $found = $this->repository->findById($user->id);

        $this->assertInstanceOf(AuthMeUser::class, $found);
        $this->assertEquals($user->id, $found->id);
    }

    public function test_create_creates_new_user(): void
    {
        $userData = [
            'username' => 'newuser',
            'realname' => 'New User',
            'email' => 'new@example.com',
            'password' => 'hashedpassword',
            'regdate' => time() * 1000,
            'regip' => '127.0.0.1',
            'ip' => '127.0.0.1'
        ];

        $user = $this->repository->create($userData);

        $this->assertInstanceOf(AuthMeUser::class, $user);
        $this->assertEquals('newuser', $user->username);
        $this->assertDatabaseHas('authme', ['username' => 'newuser']);
    }

    public function test_update_updates_user_data(): void
    {
        $user = AuthMeUser::factory()->create(['realname' => 'Old Name']);

        $result = $this->repository->update($user, ['realname' => 'New Name']);

        $this->assertTrue($result);
        $user->refresh();
        $this->assertEquals('New Name', $user->realname);
    }

    public function test_delete_removes_user(): void
    {
        $user = AuthMeUser::factory()->create();
        $userId = $user->id;

        $result = $this->repository->delete($user);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('authme', ['id' => $userId]);
    }

    public function test_get_online_users_returns_only_logged_in_users(): void
    {
        AuthMeUser::factory(3)->online()->create();
        AuthMeUser::factory(2)->offline()->create();

        $onlineUsers = $this->repository->getOnlineUsers();

        $this->assertCount(3, $onlineUsers);
        foreach ($onlineUsers as $user) {
            $this->assertTrue($user->isLogged);
        }
    }

    public function test_get_online_users_count_returns_correct_number(): void
    {
        AuthMeUser::factory(4)->online()->create();
        AuthMeUser::factory(6)->offline()->create();

        $count = $this->repository->getOnlineUsersCount();

        $this->assertEquals(4, $count);
    }

    public function test_get_total_users_returns_all_users(): void
    {
        AuthMeUser::factory(10)->create();

        $count = $this->repository->getTotalUsers();

        $this->assertEquals(10, $count);
    }

    public function test_get_registered_today_counts_correctly(): void
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        AuthMeUser::factory(3)->create(['regdate' => $today->timestamp * 1000]);
        AuthMeUser::factory(2)->create(['regdate' => $yesterday->timestamp * 1000]);

        $count = $this->repository->getRegisteredToday();

        $this->assertEquals(3, $count);
    }

    public function test_search_finds_users_by_username(): void
    {
        AuthMeUser::factory()->create(['username' => 'testuser']);
        AuthMeUser::factory()->create(['username' => 'anotheruser']);

        $results = $this->repository->search('test');

        $this->assertCount(1, $results);
        $this->assertEquals('testuser', $results->first()->username);
    }

    public function test_search_finds_users_by_realname(): void
    {
        AuthMeUser::factory()->create(['realname' => 'John Doe']);
        AuthMeUser::factory()->create(['realname' => 'Jane Smith']);

        $results = $this->repository->search('John');

        $this->assertCount(1, $results);
        $this->assertEquals('John Doe', $results->first()->realname);
    }

    public function test_get_paginated_returns_paginator(): void
    {
        AuthMeUser::factory(25)->create();

        $paginated = $this->repository->getPaginated(10);

        $this->assertEquals(25, $paginated->total());
        $this->assertEquals(10, $paginated->perPage());
        $this->assertCount(10, $paginated->items());
    }

    public function test_get_paginated_filters_by_username(): void
    {
        AuthMeUser::factory()->create(['username' => 'testuser']);
        AuthMeUser::factory(5)->create();

        $paginated = $this->repository->getPaginated(10, ['username' => 'test']);

        $this->assertEquals(1, $paginated->total());
    }

    public function test_get_paginated_filters_by_online_status(): void
    {
        AuthMeUser::factory(3)->online()->create();
        AuthMeUser::factory(2)->offline()->create();

        $paginated = $this->repository->getPaginated(10, ['is_online' => true]);

        $this->assertEquals(3, $paginated->total());
    }

    public function test_get_latest_registered_returns_recent_users(): void
    {
        AuthMeUser::factory(15)->create();

        $latest = $this->repository->getLatestRegistered(5);

        $this->assertCount(5, $latest);
    }

    public function test_exists_returns_true_if_user_exists(): void
    {
        AuthMeUser::factory()->create(['username' => 'testuser']);

        $exists = $this->repository->exists('testuser');

        $this->assertTrue($exists);
    }

    public function test_exists_returns_false_if_user_does_not_exist(): void
    {
        $exists = $this->repository->exists('nonexistent');

        $this->assertFalse($exists);
    }

    public function test_get_unique_worlds_returns_distinct_worlds(): void
    {
        AuthMeUser::factory(3)->create(['world' => 'world1']);
        AuthMeUser::factory(2)->create(['world' => 'world2']);
        AuthMeUser::factory()->create(['world' => 'world1']);

        $worlds = $this->repository->getUniqueWorlds();

        $this->assertCount(2, $worlds);
        $this->assertContains('world1', $worlds);
        $this->assertContains('world2', $worlds);
    }

    public function test_get_users_by_world_returns_filtered_users(): void
    {
        AuthMeUser::factory(3)->create(['world' => 'world1']);
        AuthMeUser::factory(2)->create(['world' => 'world2']);

        $users = $this->repository->getUsersByWorld('world1');

        $this->assertCount(3, $users);
        foreach ($users as $user) {
            $this->assertEquals('world1', $user->world);
        }
    }

    public function test_get_inactive_users_returns_correct_users(): void
    {
        $old = Carbon::now()->subDays(40);
        $recent = Carbon::now()->subDays(10);

        AuthMeUser::factory(2)->create(['lastlogin' => $old->timestamp * 1000]);
        AuthMeUser::factory(3)->create(['lastlogin' => $recent->timestamp * 1000]);

        $inactive = $this->repository->getInactiveUsers(30);

        $this->assertCount(2, $inactive);
    }

    public function test_bulk_update_updates_multiple_users(): void
    {
        $users = AuthMeUser::factory(5)->create(['world' => 'oldworld']);
        $userIds = $users->pluck('id')->toArray();

        $count = $this->repository->bulkUpdate($userIds, ['world' => 'newworld']);

        $this->assertEquals(5, $count);
        $this->assertDatabaseHas('authme', ['world' => 'newworld']);
    }

    public function test_get_users_by_ip_finds_users_with_matching_ip(): void
    {
        AuthMeUser::factory()->create(['ip' => '192.168.1.1']);
        AuthMeUser::factory()->create(['regip' => '192.168.1.1']);
        AuthMeUser::factory()->create(['ip' => '10.0.0.1']);

        $users = $this->repository->getUsersByIp('192.168.1.1');

        $this->assertCount(2, $users);
    }

    public function test_get_count_by_date_range_counts_users_in_range(): void
    {
        $start = Carbon::now()->subDays(10);
        $end = Carbon::now()->subDays(5);

        AuthMeUser::factory(3)->create(['regdate' => Carbon::now()->subDays(7)->timestamp * 1000]);
        AuthMeUser::factory(2)->create(['regdate' => Carbon::now()->subDays(20)->timestamp * 1000]);

        $count = $this->repository->getCountByDateRange($start, $end);

        $this->assertEquals(3, $count);
    }
}
