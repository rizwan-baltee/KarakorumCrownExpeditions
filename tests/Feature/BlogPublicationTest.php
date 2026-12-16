<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_future_dated_published_post_is_not_accessible_by_slug(): void
    {
        $category = BlogCategory::create([
            'name' => 'Travel Guides',
            'slug' => 'travel-guides',
            'is_active' => true,
        ]);

        $post = BlogPost::create([
            'category_id' => $category->id,
            'title' => 'Scheduled guide',
            'slug' => 'scheduled-guide',
            'content' => 'This article is not public yet.',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('blog.show', $post->slug))->assertNotFound();
    }
}
