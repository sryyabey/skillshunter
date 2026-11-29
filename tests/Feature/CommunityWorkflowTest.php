<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\CommunityOpportunities\Pages\ManageCommunityOpportunities;
use App\Filament\Manage\Resources\CommunitySources\Pages\ManageCommunitySources;
use App\Models\CommunityOpportunity;
use App\Models\CommunitySource;
use App\Models\User;
use App\Support\CommunityWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommunityWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_human_can_edit_approve_and_record_a_manual_share(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $record->forceFill(['status' => 'needs_review', 'draft_text' => 'Original draft'])->save();
        $user = User::factory()->create();
        CommunityWorkflow::review($record->id, 'ready', $user->id, ['draft_text' => 'Edited draft with disclosure.']);
        $this->assertSame('ready', $record->fresh()->status);
        CommunityWorkflow::review($record->id, 'shared', $user->id, ['shared_url' => $record->url.'#reply']);
        $record->refresh();
        $this->assertSame('shared', $record->status);
        $this->assertSame('Edited draft with disclosure.', $record->draft_text);
        $this->assertSame($user->id, $record->reviewed_by);
        $this->assertNotNull($record->shared_at);
    }

    public function test_unknown_stale_and_prohibited_rules_block_approval(): void
    {
        $user = User::factory()->create();
        foreach ([['promotion_policy' => 'unknown'], ['rules_checked_at' => now()->subDays(31)], ['promotion_policy' => 'prohibited'], ['access_approved' => false]] as $state) {
            $record = CommunityOpportunity::factory()->for(CommunitySource::factory()->state($state), 'source')->create();
            $record->forceFill(['status' => 'needs_review', 'draft_text' => 'Draft'])->save();
            try {
                CommunityWorkflow::review($record->id, 'ready', $user->id);
                $this->fail('Unsafe approval succeeded.');
            } catch (ValidationException) {
                $this->assertSame('needs_review', $record->fresh()->status);
            }
        }
    }

    public function test_restricted_community_requires_a_human_compliance_note(): void
    {
        $record = CommunityOpportunity::factory()->for(CommunitySource::factory()->state(['promotion_policy' => 'restricted']), 'source')->create();
        $record->forceFill(['status' => 'needs_review', 'draft_text' => 'Draft'])->save();
        $user = User::factory()->create();
        try {
            CommunityWorkflow::review($record->id, 'ready', $user->id);
            $this->fail('Approval without note succeeded.');
        } catch (ValidationException) {
            $this->assertSame('needs_review', $record->fresh()->status);
        }
        CommunityWorkflow::review($record->id, 'ready', $user->id, ['review_note' => 'This is the weekly promotion thread.']);
        $this->assertSame('ready', $record->fresh()->status);
    }

    public function test_rule_changes_require_review_again_before_recording_a_share(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $record->forceFill(['status' => 'needs_review', 'draft_text' => 'Draft'])->save();
        $user = User::factory()->create();
        CommunityWorkflow::review($record->id, 'ready', $user->id);
        $record->source->update(['rules_summary' => 'New rules']);
        try {
            CommunityWorkflow::review($record->id, 'shared', $user->id, ['shared_url' => $record->url]);
            $this->fail('Stale approval accepted.');
        } catch (ValidationException) {
            $this->assertSame('ready', $record->fresh()->status);
        }
        CommunityWorkflow::review($record->id, 'needs_review', $user->id);
        CommunityWorkflow::review($record->id, 'ready', $user->id);
        CommunityWorkflow::review($record->id, 'shared', $user->id, ['shared_url' => $record->url]);
        $this->assertSame('shared', $record->fresh()->status);
    }

    public function test_reject_cancels_an_inflight_lease_and_cannot_be_requeued(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $record->forceFill(['status' => 'running', 'lease_hash' => str_repeat('a', 64), 'lease_until' => now()->addMinutes(20)])->save();
        $user = User::factory()->create();
        CommunityWorkflow::review($record->id, 'rejected', $user->id);
        $this->assertNull($record->fresh()->lease_hash);
        $this->expectException(ValidationException::class);
        CommunityWorkflow::review($record->id, 'queued', $user->id);
    }

    public function test_regeneration_resets_failed_attempts_and_old_output(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $record->forceFill(['status' => 'failed', 'attempts' => 3, 'draft_text' => 'Old draft', 'error' => 'Timeout'])->save();
        CommunityWorkflow::review($record->id, 'queued', User::factory()->create()->id);
        $record->refresh();
        $this->assertSame('queued', $record->status);
        $this->assertSame(0, $record->attempts);
        $this->assertNull($record->draft_text);
        $this->assertNull($record->error);
    }

    public function test_panel_permissions_and_draft_review_actions(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'panel_user']));
        $this->actingAs($user)->get(route('filament.manage.resources.community-opportunities.index'))->assertForbidden();
        foreach (['ViewAny:CommunityOpportunity', 'View:CommunityOpportunity', 'ViewAny:CommunitySource'] as $permission) {
            $user->givePermissionTo(Permission::create(['name' => $permission]));
        }
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        $record = CommunityOpportunity::factory()->create();
        $record->forceFill(['status' => 'needs_review', 'draft_text' => 'Initial draft'])->save();
        Livewire::test(ManageCommunitySources::class)->assertSuccessful()->assertCanSeeTableRecords([$record->source]);
        Livewire::test(ManageCommunityOpportunities::class)
            ->assertSuccessful()->assertCanSeeTableRecords([$record])
            ->assertTableActionHidden('approve', $record)
            ->mountTableAction('view', $record)->assertHasNoTableActionErrors();
        $user->givePermissionTo(Permission::create(['name' => 'Update:CommunityOpportunity']));
        Livewire::test(ManageCommunityOpportunities::class)
            ->assertTableActionVisible('approve', $record)
            ->callTableAction('approve', $record, ['draft_text' => 'Human edited reply', 'review_note' => 'Checked rules'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('ready', $record->fresh()->status);
        $this->assertSame('Human edited reply', $record->fresh()->draft_text);
    }
}
