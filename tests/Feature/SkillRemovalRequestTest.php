<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\SkillRemovalRequests\Pages\ManageSkillRemovalRequests;
use App\Filament\Manage\Resources\Skills\Pages\ManageSkills;
use App\Models\Skill;
use App\Models\SkillRemovalRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SkillRemovalRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_submit_a_request_for_a_published_skill(): void
    {
        $skill = Skill::factory()->published()->create();
        $this->get(route('detail', $skill->slug))->assertOk()->assertSee('Request removal');
        $this->get(route('skill-removal.create', ['skill' => $skill->slug]))->assertOk()->assertSee($skill->slug);
        $this->post(route('skill-removal.store'), ['skill_slug' => route('detail', $skill->slug), 'name' => 'Owner', 'email' => 'owner@example.com', 'reason' => 'I maintain this source.'])
            ->assertRedirect(route('skill-removal.create'));
        $this->assertDatabaseHas('skill_removal_requests', ['skill_id' => $skill->id, 'status' => 'pending', 'email' => 'owner@example.com']);
        $this->post(route('skill-removal.store'), ['skill_slug' => 'missing', 'name' => 'Owner', 'email' => 'owner@example.com', 'reason' => 'Owner'])
            ->assertSessionHasErrors('skill_slug');
    }

    public function test_authorized_editor_can_approve_and_unpublish(): void
    {
        $skill = Skill::factory()->published()->create();
        $request = SkillRemovalRequest::create(['skill_id' => $skill->id, 'skill_slug' => $skill->slug, 'skill_title' => $skill->title, 'name' => 'Owner', 'email' => 'owner@example.com', 'reason' => 'Owner']);
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:SkillSuggestion', 'Update:SkillSuggestion', 'ViewAny:Skill', 'Update:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::firstOrCreate(['name' => $permission]));
        }
        $this->get('/api/public/v1/skills/'.$skill->slug)->assertOk();
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageSkillRemovalRequests::class)->callTableAction('approve', $request)->assertHasNoTableActionErrors();
        $this->assertFalse($skill->refresh()->is_published);
        $this->assertSame('approved', $request->refresh()->status);
        $this->assertSame($editor->id, $request->reviewed_by);
        Livewire::test(ManageSkills::class)->assertSee('Removal approved');
        $this->get(route('detail', $skill->slug))->assertNotFound();
        $this->get('/api/public/v1/skills/'.$skill->slug)->assertNotFound();
    }

    public function test_editor_without_skill_update_permission_cannot_approve(): void
    {
        $skill = Skill::factory()->published()->create();
        $request = SkillRemovalRequest::create(['skill_id' => $skill->id, 'skill_slug' => $skill->slug, 'skill_title' => $skill->title, 'name' => 'Owner', 'email' => 'owner@example.com', 'reason' => 'Owner']);
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:SkillSuggestion', 'Update:SkillSuggestion'] as $permission) {
            $editor->givePermissionTo(Permission::firstOrCreate(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageSkillRemovalRequests::class)->assertTableActionHidden('approve', $request);
        $this->assertTrue($skill->refresh()->is_published);
        $this->assertSame('pending', $request->refresh()->status);
    }

    public function test_dashboard_shows_pending_removals_only_to_authorized_editors(): void
    {
        $skill = Skill::factory()->published()->create();
        SkillRemovalRequest::create(['skill_id' => $skill->id, 'skill_slug' => $skill->slug, 'skill_title' => $skill->title, 'name' => 'Pending owner', 'email' => 'owner@example.com', 'reason' => 'Owner']);
        $completed = SkillRemovalRequest::create(['skill_id' => $skill->id, 'skill_slug' => $skill->slug, 'skill_title' => $skill->title, 'name' => 'Reviewed owner', 'email' => 'reviewed@example.com', 'reason' => 'Owner']);
        $completed->forceFill(['status' => 'approved'])->save();
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        $editor->givePermissionTo(Permission::firstOrCreate(['name' => 'ViewAny:Skill']));
        $this->actingAs($editor)->get(route('filament.manage.pages.dashboard'))->assertOk()->assertDontSee('Pending removal requests');

        $editor->givePermissionTo(Permission::firstOrCreate(['name' => 'ViewAny:SkillSuggestion']));
        $pendingUrl = route('filament.manage.resources.skill-removal-requests.index', ['filters' => ['status' => ['value' => 'pending']]]);
        $this->get(route('filament.manage.pages.dashboard'))->assertOk()
            ->assertSee('Pending removal requests')
            ->assertSee($pendingUrl);
        $this->get($pendingUrl)->assertOk()->assertSee('Pending owner')->assertDontSee('Reviewed owner');
        $this->get(route('filament.manage.resources.skill-removal-requests.index'))->assertOk()->assertSee('Reviewed owner');
    }
}
