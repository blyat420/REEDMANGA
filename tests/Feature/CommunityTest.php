<?php

namespace Tests\Feature;

use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Models\Manga;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_read_but_not_write(): void
    {
        CommunityPost::factory()->create(['content' => 'Visible to all']);
        $this->get('/community')->assertOk()->assertSee('Visible to all');
        $this->post('/community/posts', ['content' => 'Hi'])->assertRedirect(route('login'));
        $this->assertSame(1, CommunityPost::count());
    }

    public function test_posting_escapes_html_and_only_links_public_manga(): void
    {
        $user = User::factory()->create();
        $draft = Manga::factory()->draft()->create();

        $this->actingAs($user)->post('/community/posts', ['content' => '<img src=x onerror=alert(1)> hello', 'manga_id' => $draft->id])->assertRedirect();
        $post = CommunityPost::firstOrFail();
        $this->assertNull($post->manga_id);
        $this->assertSame('published', $post->status);

        $html = $this->get('/community')->getContent();
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; hello', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);

        $this->actingAs($user)->post('/community/posts', ['content' => str_repeat('a', CommunityPost::MAX_LENGTH + 1)])->assertSessionHasErrors('content');
        $this->actingAs($user)->post('/community/posts', ['content' => ''])->assertSessionHasErrors('content');
    }

    public function test_approval_mode_keeps_posts_pending_and_visible_only_to_author(): void
    {
        SiteSetting::put(['community_require_approval' => '1']);
        $author = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($author)->post('/community/posts', ['content' => 'Waiting for review']);
        $this->assertSame('pending', CommunityPost::first()->status);
        $this->actingAs($author)->get('/community')->assertSee('Waiting for review')->assertSee('Pending review');
        $this->actingAs($other)->get('/community')->assertDontSee('Waiting for review');
        $this->post('/logout');
        $this->get('/community')->assertDontSee('Waiting for review');
    }

    public function test_like_and_save_toggle_with_json(): void
    {
        $post = CommunityPost::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson("/community/posts/{$post->id}/like")->assertOk()->assertJson(['active' => true, 'count' => 1]);
        $this->actingAs($user)->postJson("/community/posts/{$post->id}/like")->assertOk()->assertJson(['active' => false, 'count' => 0]);
        $this->actingAs($user)->postJson("/community/posts/{$post->id}/save")->assertOk()->assertJson(['active' => true]);
        $this->actingAs($user)->get('/community?view=saved')->assertSee($post->content);

        $hidden = CommunityPost::factory()->create(['status' => 'hidden']);
        $this->actingAs($user)->postJson("/community/posts/{$hidden->id}/like")->assertNotFound();
    }

    public function test_users_can_only_delete_their_own_posts_and_comments(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $post = CommunityPost::factory()->for($owner)->create();
        $this->actingAs($other)->post("/community/posts/{$post->id}/comments", ['content' => 'Nice'])->assertRedirect();
        $comment = CommunityComment::firstOrFail();

        $this->actingAs($other)->delete("/community/posts/{$post->id}")->assertForbidden();
        $this->actingAs($owner)->delete("/community/comments/{$comment->id}")->assertForbidden();
        $this->actingAs($other)->delete("/community/comments/{$comment->id}")->assertRedirect();
        $this->actingAs($owner)->delete("/community/posts/{$post->id}")->assertRedirect();
        $this->assertSame(0, CommunityPost::count());
    }

    public function test_moderators_can_hide_and_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $post = CommunityPost::factory()->create(['content' => 'Moderate me']);

        $this->actingAs($admin)->patch("/admin/community/posts/{$post->id}", ['status' => 'hidden'])->assertRedirect();
        $this->post('/logout');
        $this->get('/community')->assertDontSee('Moderate me');

        $this->actingAs($admin)->get("/admin/community/posts/{$post->id}")->assertOk()->assertSee('Moderate me');
        $this->actingAs($admin)->delete("/admin/community/posts/{$post->id}")->assertRedirect(route('admin.community.index'));
        $this->assertSame(0, CommunityPost::count());

        $reader = User::factory()->create();
        $post2 = CommunityPost::factory()->create();
        $this->actingAs($reader)->patch("/admin/community/posts/{$post2->id}", ['status' => 'hidden'])->assertForbidden();
    }

    public function test_back_redirect_ignores_foreign_referers(): void
    {
        $user = User::factory()->create();
        $post = CommunityPost::factory()->create();
        $this->actingAs($user)->withHeader('Referer', 'https://evil.example/phish')
            ->post("/community/posts/{$post->id}/like")
            ->assertRedirectContains(url('/community'));
    }
}
