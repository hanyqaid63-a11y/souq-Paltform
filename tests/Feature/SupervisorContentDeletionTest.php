<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Filament\Resources\Comments\Pages\ManageComments;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\User;
use App\Models\UserStrike;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SupervisorContentDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('supervisor'));
    }

    public function test_supervisor_can_permanently_delete_any_post_and_its_files_and_children(): void
    {
        Storage::fake('posts_private');
        $admin = Admin::factory()->create();
        $post = Post::factory()->for(User::factory()->create())->create();
        $comment = Comment::factory()->for($post)->create();
        $contactClick = PostContactClick::factory()->for($post)->create();
        $imagePath = 'posts/'.$post->id.'/01J9Y6N1TW2GRQF8P0WSH3J7CA.webp';
        Storage::disk('posts_private')->put($imagePath, 'image contents');
        $image = $post->images()->create([
            'path' => $imagePath,
            'width' => 400,
            'height' => 300,
            'size_bytes' => 15,
            'sort_order' => 0,
        ]);

        Livewire::actingAs($admin, 'admin')
            ->test(ListPosts::class)
            ->callTableAction('permanently_delete', $post)
            ->assertHasNoTableActionErrors();

        $this->assertModelMissing($post);
        $this->assertModelMissing($comment);
        $this->assertModelMissing($contactClick);
        $this->assertModelMissing($image);
        Storage::disk('posts_private')->assertMissing($imagePath);
    }

    public function test_supervisor_can_permanently_delete_removed_comments_and_keep_strike_history(): void
    {
        $admin = Admin::factory()->create();
        $comment = Comment::factory()->create([
            'status' => CommentStatus::Removed,
        ]);
        $strike = UserStrike::factory()
            ->for($comment->user)
            ->for($comment)
            ->create(['comment_body_snapshot' => $comment->body]);

        Livewire::actingAs($admin, 'admin')
            ->test(ManageComments::class)
            ->callTableAction('permanently_delete', $comment)
            ->assertHasNoTableActionErrors();

        $this->assertModelMissing($comment);
        $this->assertDatabaseHas('user_strikes', [
            'id' => $strike->id,
            'comment_id' => null,
            'comment_body_snapshot' => $comment->body,
        ]);
    }

    public function test_supervisor_can_filter_posts_older_than_one_week_and_delete_them_permanently(): void
    {
        $this->travelTo(now()->startOfSecond());
        $admin = Admin::factory()->create();
        $oldPost = Post::factory()
            ->for(User::factory()->create())
            ->create(['created_at' => now()->subDays(8)]);
        $exactlyOneWeekOldPost = Post::factory()
            ->for(User::factory()->create())
            ->create(['created_at' => now()->subWeek()]);
        $recentPost = Post::factory()
            ->for(User::factory()->create())
            ->create(['created_at' => now()->subDays(3)]);

        $table = Livewire::actingAs($admin, 'admin')
            ->test(ListPosts::class)
            ->filterTable('older_than_week')
            ->assertCanSeeTableRecords([$oldPost])
            ->assertCanNotSeeTableRecords([$exactlyOneWeekOldPost, $recentPost]);

        $table->callTableAction('permanently_delete', $oldPost)
            ->assertHasNoTableActionErrors();

        $this->assertModelMissing($oldPost);
        $this->assertModelExists($exactlyOneWeekOldPost);
        $this->assertModelExists($recentPost);
    }

    public function test_public_users_cannot_access_the_supervisor_content_management_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/supervisor/posts')
            ->assertRedirect('/supervisor/login');
        $this->get('/supervisor/comments')
            ->assertRedirect('/supervisor/login');
    }
}
