<?php

namespace Tests\Unit;

use App\Models\AuthMeUser;
use App\Repositories\AuthMeUserRepository;
use App\Services\AuthMeStatsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthMeStatsServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthMeStatsService $statsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->statsService = new AuthMeStatsService(app(AuthMeUserRepository::class));
    }

    public function test_get_general_stats_returns_correct_data(): void
    {
        // Create test data
        AuthMeUser::factory(10)->create();
        AuthMeUser::factory(3)->online()->create();

        $stats = $this->statsService->getGeneralStats();

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_users', $stats);
        $this->assertArrayHasKey('online_users', $stats);
        $this->assertArrayHasKey('registered_today', $stats);
        $this->assertArrayHasKey('registered_this_week', $stats);
        $this->assertArrayHasKey('registered_this_month', $stats);
        $this->assertEquals(13, $stats['total_users']);
        $this->assertEquals(3, $stats['online_users']);
    }

    public function test_get_online_users_returns_correct_format(): void
    {
        AuthMeUser::factory(2)->online()->create();
        AuthMeUser::factory(3)->offline()->create();

        $onlineUsers = $this->statsService->getOnlineUsers();

        $this->assertIsArray($onlineUsers);
        $this->assertCount(2, $onlineUsers);

        foreach ($onlineUsers as $user) {
            $this->assertArrayHasKey('username', $user);
            $this->assertArrayHasKey('realname', $user);
            $this->assertArrayHasKey('world', $user);
            $this->assertArrayHasKey('coordinates', $user);
            $this->assertArrayHasKey('last_login', $user);
        }
    }

    public function test_get_registration_stats_returns_correct_days(): void
    {
        $stats = $this->statsService->getRegistrationStats(7);

        $this->assertIsArray($stats);
        $this->assertCount(7, $stats);

        foreach ($stats as $stat) {
            $this->assertArrayHasKey('date', $stat);
            $this->assertArrayHasKey('count', $stat);
        }
    }

    public function test_get_registration_stats_counts_users_correctly(): void
    {
        // Create users registered today
        $today = Carbon::today();
        AuthMeUser::factory(3)->create([
            'regdate' => $today->timestamp * 1000
        ]);

        $stats = $this->statsService->getRegistrationStats(1);

        $this->assertEquals(3, $stats[0]['count']);
    }

    public function test_get_top_players_returns_limited_results(): void
    {
        AuthMeUser::factory(15)->create();

        $topPlayers = $this->statsService->getTopPlayers(10);

        $this->assertIsArray($topPlayers);
        $this->assertLessThanOrEqual(10, count($topPlayers));
    }

    public function test_get_world_stats_returns_correct_structure(): void
    {
        AuthMeUser::factory(5)->create(['world' => 'world1']);
        AuthMeUser::factory(3)->create(['world' => 'world2']);

        $worldStats = $this->statsService->getWorldStats();

        $this->assertIsArray($worldStats);
        $this->assertGreaterThan(0, count($worldStats));

        foreach ($worldStats as $stat) {
            $this->assertArrayHasKey('world', $stat);
            $this->assertArrayHasKey('total_users', $stat);
            $this->assertArrayHasKey('online_users', $stat);
            $this->assertArrayHasKey('percentage', $stat);
        }
    }

    public function test_get_activity_stats_returns_correct_structure(): void
    {
        AuthMeUser::factory(10)->create();
        AuthMeUser::factory(3)->online()->create();

        $activityStats = $this->statsService->getActivityStats();

        $this->assertIsArray($activityStats);
        $this->assertArrayHasKey('total_users', $activityStats);
        $this->assertArrayHasKey('online_users', $activityStats);
        $this->assertArrayHasKey('online_percentage', $activityStats);
        $this->assertArrayHasKey('active_today', $activityStats);
        $this->assertArrayHasKey('active_this_week', $activityStats);
        $this->assertArrayHasKey('activity_rate_today', $activityStats);
        $this->assertArrayHasKey('activity_rate_week', $activityStats);
    }

    public function test_get_activity_stats_calculates_percentages_correctly(): void
    {
        // Create 10 total users, 5 online
        AuthMeUser::factory(5)->create();
        AuthMeUser::factory(5)->online()->create();

        $activityStats = $this->statsService->getActivityStats();

        $this->assertEquals(10, $activityStats['total_users']);
        $this->assertEquals(5, $activityStats['online_users']);
        $this->assertEquals(50.0, $activityStats['online_percentage']);
    }

    public function test_get_activity_stats_handles_zero_users(): void
    {
        $activityStats = $this->statsService->getActivityStats();

        $this->assertEquals(0, $activityStats['total_users']);
        $this->assertEquals(0, $activityStats['online_users']);
        $this->assertEquals(0, $activityStats['online_percentage']);
        $this->assertEquals(0, $activityStats['activity_rate_today']);
        $this->assertEquals(0, $activityStats['activity_rate_week']);
    }
}
