<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicFeedAndContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_phones_load_more_posts_instead_of_page_links_and_filters_are_kept(): void
    {
        for ($index = 0; $index < 25; $index++) {
            $this->publishedPost(User::factory()->create(), 'toyota-'.$index, now()->subMinutes($index));
        }

        $this->get(route('home', ['q' => 'toyota']))
            ->assertOk()
            ->assertSee('data-next-page="2"', false)
            ->assertSee('q=toyota&amp;page=2', false);

        $this->get(route('home', ['q' => 'toyota', 'page' => 2]))
            ->assertOk()
            ->assertSee('toyota-24')
            ->assertDontSee('data-feed-loader', false);
    }

    public function test_feed_shows_only_published_posts_newest_first_and_paginates_twenty_four_per_page_with_bounded_queries(): void
    {
        $this->travelTo(now()->startOfMinute());
        $publishedPosts = [];
        $firstImage = null;

        for ($index = 0; $index < 25; $index++) {
            $post = $this->publishedPost(
                User::factory()->create(),
                'public-feed-marker-'.$index,
                now()->subMinutes($index),
            );
            $publishedPosts[] = $post;
            $image = $post->images()->create([
                'path' => 'posts/'.$post->id.'/image-'.$index.'.webp',
                'width' => 800,
                'height' => 600,
                'size_bytes' => 1200,
                'sort_order' => 0,
            ]);
            $firstImage ??= $image;
        }

        foreach ([PostStatus::Pending, PostStatus::Rejected, PostStatus::Removed] as $status) {
            Post::factory()->for(User::factory()->create())->create([
                'caption' => 'hidden-'.$status->value,
                'status' => $status,
                'published_at' => null,
            ]);
        }

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('public-feed-marker-0')
            ->assertSee('public-feed-marker-23')
            ->assertDontSee('public-feed-marker-24')
            ->assertDontSee('hidden-pending')
            ->assertDontSee('hidden-rejected')
            ->assertDontSee('hidden-removed')
            ->assertSee(route('posts.images.show', $firstImage));
        $this->assertLessThanOrEqual(7, count($queries));

        $content = (string) $response->getContent();
        $newestPosition = strpos($content, 'public-feed-marker-0');
        $oldestVisiblePosition = strpos($content, 'public-feed-marker-9');
        $this->assertIsInt($newestPosition);
        $this->assertIsInt($oldestVisiblePosition);
        $this->assertLessThan($oldestVisiblePosition, $newestPosition);

        $this->get(route('home', ['page' => 2]))
            ->assertOk()
            ->assertSee('public-feed-marker-24')
            ->assertDontSee('public-feed-marker-23')
            ->assertDontSee('hidden-pending');
    }

    public function test_feed_escapes_captions_and_does_not_expose_publisher_contact_details(): void
    {
        $publisher = User::factory()->create([
            'name' => 'Feed Publisher',
            'email' => 'publisher-private@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
        ]);
        $post = $this->publishedPost($publisher, '<script>alert("feed-xss")</script>');

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;feed-xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("feed-xss")</script>', false)
            ->assertSee(__('ui.contact_via_whatsapp'))
            ->assertDontSee(__('ui.contact_click_recorded_note'))
            ->assertSee(route('posts.contact', $post))
            ->assertSee('formtarget="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);
        $response->assertDontSee('publisher-private@example.test')
            ->assertDontSee('01012345678');
    }

    public function test_published_feed_images_are_loaded_from_the_authorized_image_route(): void
    {
        Storage::fake('posts_private');
        $post = $this->publishedPost(User::factory()->create(), 'Feed image post');
        $imagePath = 'posts/'.$post->id.'/01J9Y6N1TW2GRQF8P0WSH3J7CA.webp';
        Storage::disk('posts_private')->put($imagePath, $this->webpBytes());
        $image = $post->images()->create([
            'path' => $imagePath,
            'width' => 400,
            'height' => 300,
            'size_bytes' => 1200,
            'sort_order' => 0,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('posts.images.show', $image))
            ->assertSee('loading="lazy"', false)
            ->assertSee('width="400"', false)
            ->assertSee('height="300"', false);

        $this->get(route('posts.images.show', $image))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_guest_contact_submission_redirects_to_login_and_login_returns_to_the_feed(): void
    {
        $post = $this->publishedPost(User::factory()->create(), 'Guest contact post');
        $user = User::factory()->create(['password' => 'password']);

        $this->post(route('posts.contact', $post))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('home'));
        $this->assertDatabaseCount('post_contact_clicks', 0);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));
    }

    public function test_contact_route_rejects_get_requests(): void
    {
        $post = $this->publishedPost(User::factory()->create(), 'Method check');

        $this->get(route('posts.contact', $post))
            ->assertMethodNotAllowed();
        $this->assertDatabaseCount('post_contact_clicks', 0);
    }

    public function test_author_does_not_see_or_use_their_own_contact_button(): void
    {
        $publisher = User::factory()->create();
        $post = $this->publishedPost($publisher, 'Own post contact');

        $this->actingAs($publisher)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('posts.contact', $post));

        $this->post(route('posts.contact', $post))
            ->assertForbidden();
        $this->assertDatabaseCount('post_contact_clicks', 0);
    }

    public function test_valid_contact_submission_records_click_and_redirects_to_encoded_whatsapp_url(): void
    {
        $publisher = User::factory()->create(['whatsapp_number' => '01012345678']);
        $clicker = User::factory()->create();
        $post = $this->publishedPost($publisher, 'منتج <strong>جميل</strong>');

        $response = $this->actingAs($clicker)
            ->post(route('posts.contact', $post));

        $response->assertRedirect(
            'https://wa.me/201012345678?text='.rawurlencode('مرحباً، أود الاستفسار عن منشورك: منتج جميل'),
        );
        $this->assertDatabaseHas('post_contact_clicks', [
            'post_id' => $post->id,
            'clicker_id' => $clicker->id,
            'publisher_id' => $publisher->id,
        ]);
        $this->assertDatabaseCount('post_contact_clicks', 1);
        $this->assertEqualsCanonicalizing(
            ['id', 'post_id', 'clicker_id', 'publisher_id', 'created_at'],
            Schema::getColumnListing('post_contact_clicks'),
        );
    }

    public function test_blocked_users_and_non_published_posts_cannot_record_contact_clicks(): void
    {
        $publisher = User::factory()->create();
        $blockedUser = User::factory()->create(['blocked_at' => now()]);
        $publishedPost = $this->publishedPost($publisher, 'Blocked contact');

        $this->actingAs($blockedUser)
            ->post(route('posts.contact', $publishedPost))
            ->assertRedirect(route('login'));
        $this->assertDatabaseCount('post_contact_clicks', 0);

        auth()->logout();
        $activeUser = User::factory()->create();
        $pendingPost = Post::factory()->for($publisher)->create();

        $this->actingAs($activeUser)
            ->post(route('posts.contact', $pendingPost))
            ->assertNotFound();
        $this->assertDatabaseCount('post_contact_clicks', 0);
    }

    public function test_contact_submission_is_limited_to_twenty_requests_per_user_per_minute(): void
    {
        $publisher = User::factory()->create();
        $clicker = User::factory()->create();
        $post = $this->publishedPost($publisher, 'Rate limited post');
        $this->actingAs($clicker);

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->post(route('posts.contact', $post))
                ->assertRedirect('https://wa.me/20'.substr($publisher->whatsapp_number, 1).'?text='
                    .rawurlencode('مرحباً، أود الاستفسار عن منشورك: Rate limited post'));
        }

        $this->post(route('posts.contact', $post))
            ->assertTooManyRequests();
        $this->assertDatabaseCount('post_contact_clicks', 20);
    }

    public function test_author_sees_aggregate_contact_counts_but_never_clicker_identities(): void
    {
        $publisher = User::factory()->create();
        $post = $this->publishedPost($publisher, 'Private contact aggregates');
        $firstClicker = User::factory()->create([
            'name' => 'Private Clicker One',
            'email' => 'clicker-one-private@example.test',
            'phone' => '01012345678',
            'whatsapp_number' => '01012345678',
        ]);
        $secondClicker = User::factory()->create([
            'name' => 'Private Clicker Two',
            'email' => 'clicker-two-private@example.test',
            'phone' => '01012345679',
            'whatsapp_number' => '01012345679',
        ]);
        $this->contactClick($post, $firstClicker, $publisher);
        $this->contactClick($post, $firstClicker, $publisher);
        $this->contactClick($post, $secondClicker, $publisher);

        $this->assertTrue(Gate::forUser($publisher)->allows('viewContactMetrics', $post));
        $this->assertFalse(Gate::forUser($firstClicker)->allows('viewContactMetrics', $post));

        $response = $this->actingAs($publisher)->get(route('my-posts'));

        $response->assertOk()
            ->assertSee('Private contact aggregates')
            ->assertSeeText(__('ui.post_contact_clicks').': 3')
            ->assertSeeText(__('ui.post_unique_interested_users').': 2')
            ->assertDontSee('Private Clicker One')
            ->assertDontSee('Private Clicker Two')
            ->assertDontSee('clicker-one-private@example.test')
            ->assertDontSee('01012345678')
            ->assertDontSee('01012345679');

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get(route('my-posts'))
            ->assertOk()
            ->assertDontSee('Private contact aggregates')
            ->assertDontSee(__('ui.post_contact_clicks'));
    }

    private function publishedPost(User $publisher, string $caption, ?DateTimeInterface $publishedAt = null): Post
    {
        $post = Post::factory()->for($publisher)->create([
            'caption' => $caption,
            'status' => PostStatus::Published,
            'published_at' => $publishedAt ?? now(),
        ]);

        return $post;
    }

    private function contactClick(
        Post $post,
        User $clicker,
        User $publisher,
        ?DateTimeInterface $createdAt = null,
    ): PostContactClick {
        return PostContactClick::query()->create([
            'post_id' => $post->id,
            'clicker_id' => $clicker->id,
            'publisher_id' => $publisher->id,
            'created_at' => $createdAt ?? now(),
        ]);
    }

    private function webpBytes(): string
    {
        $image = imagecreatetruecolor(400, 300);
        ob_start();
        imagewebp($image, null, 85);
        $content = ob_get_clean();
        imagedestroy($image);

        return is_string($content) ? $content : '';
    }
}
