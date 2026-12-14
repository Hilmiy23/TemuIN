<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_soft_delete_one_comment_without_removing_the_report_or_other_comments(): void
    {
        $item = Item::factory()->create();
        $comment = Comment::factory()->for($item)->create(['body' => 'Komentar spam.']);
        $other = Comment::factory()->for($item)->create(['body' => 'Coba tanya ke petugas gedung.']);
        $page = route('items.show', [$item, 'q' => 'dompet']);
        $delete = route('admin.comments.destroy', $comment);

        $this->actingAs(User::factory()->admin()->create())->get($page)
            ->assertOk()->assertSee($delete);
        $this->delete($delete)->assertRedirect($page.'#komentar')->assertSessionHas('status');
        $this->assertSoftDeleted($comment);

        $this->get($page)->assertOk()->assertSee('Komentar (1)')
            ->assertDontSeeText($comment->body)->assertSeeText($other->body);
        $this->getJson(route('api.items.comments.index', $item))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $other->id);
    }

    public function test_guests_and_members_cannot_delete_comments_even_as_author_or_report_owner(): void
    {
        $comment = Comment::factory()->create();
        $page = route('items.show', $comment->item);
        $delete = route('admin.comments.destroy', $comment);

        $this->get($page)->assertOk()->assertDontSee($delete);
        $this->delete($delete)->assertRedirect(route('login'));

        foreach ([$comment->user, $comment->item->user] as $member) {
            $this->actingAs($member)->get($page)->assertOk()->assertDontSee($delete);
            $this->delete($delete)->assertForbidden();
        }

        $this->assertNotSoftDeleted($comment);
    }

    public function test_review_only_changes_visibility_when_the_admin_chooses_to_take_down_a_report(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach ([['reviewed', true], ['reviewed', false], ['dismissed', true]] as [$action, $takedown]) {
            $item = Item::factory()->found()->resolved()->create();
            $report = ItemReport::factory()->for($item)->create();
            $this->patch(route('admin.reports.review', $report), [
                'action' => $action, 'takedown' => $takedown, 'note' => 'Foto memuat data pribadi.',
            ])->assertSessionHasNoErrors();
            $this->assertSame($action, $report->fresh()->status);
            $this->assertSame($takedown && $action === 'reviewed', $item->fresh()->is_taken_down);
            if ($item->fresh()->is_taken_down) {
                $this->get(route('admin.items.index'))->assertSee('Foto memuat data pribadi.');
                $this->patch(route('admin.items.restore', $item))->assertSessionHasNoErrors();
                $this->assertFalse($item->fresh()->is_taken_down);
                $this->assertSame('resolved', $item->fresh()->status);
                $this->get('/')->assertDontSee($item->title);
            }
        }
        $this->get(route('admin.reports.index'))->assertSee('Ditutup tanpa tindakan');
    }
}
