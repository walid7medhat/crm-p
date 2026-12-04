<?php

namespace Tests\Feature\Lead;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Lead Search "Team" filter members:
 *  - admin with direct sales → admin + direct sales only
 *  - otherwise               → leader + everyone under them
 */
class TeamFilterMembersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_with_direct_sales_uses_only_direct_sales(): void
    {
        $admin = $this->makeUser('admin');
        $sales1 = $this->makeUser('sales', $admin);
        $sales2 = $this->makeUser('sales', $admin);
        $teamLead = $this->makeUser('team_lead', $admin);
        $deepSales = $this->makeUser('sales', $teamLead);

        $ids = $admin->teamFilterMemberIds();
        sort($ids);
        $expected = [$admin->id, $sales1->id, $sales2->id];
        sort($expected);

        $this->assertSame($expected, $ids);
        $this->assertNotContains($teamLead->id, $ids);
        $this->assertNotContains($deepSales->id, $ids);
    }

    public function test_admin_without_direct_sales_uses_whole_subtree(): void
    {
        $admin = $this->makeUser('admin');
        $teamLead = $this->makeUser('team_lead', $admin);
        $deepSales = $this->makeUser('sales', $teamLead);

        $ids = $admin->teamFilterMemberIds();

        foreach ([$admin, $teamLead, $deepSales] as $member) {
            $this->assertContains($member->id, $ids);
        }
    }

    public function test_non_admin_leader_uses_whole_subtree(): void
    {
        $manager = $this->makeUser('manager');
        $sales = $this->makeUser('sales', $manager);
        $teamLead = $this->makeUser('team_lead', $manager);
        $deepSales = $this->makeUser('sales', $teamLead);

        $ids = $manager->teamFilterMemberIds();

        foreach ([$manager, $sales, $teamLead, $deepSales] as $member) {
            $this->assertContains($member->id, $ids);
        }
    }

    public function test_several_teams_are_combined_and_unknown_ids_skipped(): void
    {
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales', $admin);
        $manager = $this->makeUser('manager');
        $managerSales = $this->makeUser('sales', $manager);

        $ids = User::teamFilterMemberIdsFor([$admin->id, $manager->id, 999999999]);

        foreach ([$admin, $sales, $manager, $managerSales] as $member) {
            $this->assertContains($member->id, $ids);
        }
        $this->assertSame(count($ids), count(array_unique($ids)));
    }

    public function test_chosen_responsible_person_always_counts_as_team_member(): void
    {
        // Picking a team lead who reports straight to an admin fills in that admin as Team;
        // the admin's team is "direct sales only", so without this the team lead's own leads
        // would be filtered out.
        $admin = $this->makeUser('admin');
        $sales = $this->makeUser('sales', $admin);
        $teamLead = $this->makeUser('team_lead', $admin);

        $withoutPick = User::teamFilterMemberIdsFor([$admin->id]);
        $this->assertNotContains($teamLead->id, $withoutPick);

        $withPick = User::teamFilterMemberIdsFor([$admin->id], [$teamLead->id]);
        foreach ([$admin, $sales, $teamLead] as $member) {
            $this->assertContains($member->id, $withPick);
        }
        $this->assertSame(count($withPick), count(array_unique($withPick)));
    }

    private function makeUser(string $role, ?User $parent = null): User
    {
        Role::findOrCreate($role, 'api');

        $user = User::create([
            'name' => 'Team filter '.$role.' '.Str::random(6),
            'email' => 'team-filter-'.Str::lower(Str::random(12)).'@example.test',
            'password' => bcrypt('secret'),
            'parent_id' => $parent?->id,
            'status' => 'active',
        ]);
        $user->assignRole(Role::findByName($role, 'api'));

        return $user;
    }
}
