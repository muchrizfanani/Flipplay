<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_can_be_created_updated_shown_and_deleted(): void
    {
        $createResponse = $this->postJson('/api/media', [
            'title' => 'Aurora Archive',
            'type' => 'anime',
            'genre' => 'Fantasy',
            'rating' => 8.5,
            'release_year' => 2025,
            'total_episodes' => 12,
            'studio' => 'Northstar Studio',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.title', 'Aurora Archive')
            ->assertJsonPath('data.type', 'anime');

        $mediaId = $createResponse->json('data.id');

        $this->patchJson("/api/media/{$mediaId}", ['title' => 'Aurora Archive: Redux'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Aurora Archive: Redux');

        $this->getJson("/api/media/{$mediaId}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Aurora Archive: Redux')
            ->assertJsonPath('data.users', []);

        $this->deleteJson("/api/media/{$mediaId}")->assertNoContent();
        $this->getJson("/api/media/{$mediaId}")->assertNotFound();
    }

    public function test_media_title_is_required_and_unique(): void
    {
        Media::factory()->create(['title' => 'Existing Title']);

        $this->postJson('/api/media', ['type' => 'anime'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->postJson('/api/media', [
            'title' => 'Existing Title',
            'type' => 'manga',
        ])->assertUnprocessable()->assertJsonValidationErrors('title');
    }

    public function test_media_update_allows_its_own_title_but_rejects_another_media_title(): void
    {
        $media = Media::factory()->create(['title' => 'First Title']);
        Media::factory()->create(['title' => 'Second Title']);

        $this->patchJson("/api/media/{$media->id}", ['title' => 'First Title'])
            ->assertOk()
            ->assertJsonPath('data.title', 'First Title');

        $this->patchJson("/api/media/{$media->id}", ['title' => 'Second Title'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_media_can_be_filtered_by_title(): void
    {
        Media::factory()->create(['title' => 'Aurora Archive']);
        Media::factory()->create(['title' => 'Ocean Atlas']);

        $this->getJson('/api/media?search=aurora')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Aurora Archive');
    }

    public function test_media_detail_includes_users_who_collected_it(): void
    {
        $media = Media::factory()->create();
        $user = User::factory()->create(['name' => 'Collection Owner']);
        $user->media()->attach($media);

        $this->getJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath('data.users.0.id', $user->id)
            ->assertJsonPath('data.users.0.name', 'Collection Owner');
    }

    public function test_user_can_add_list_and_remove_collection_media(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('data.0.id', $user->id);

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id])
            ->assertCreated()
            ->assertJsonPath('data.media.0.id', $media->id);

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id])
            ->assertStatus(409);

        $this->getJson("/api/users/{$user->id}/collection")
            ->assertOk()
            ->assertJsonPath('data.media.0.id', $media->id);

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertNoContent();

        $this->getJson("/api/users/{$user->id}/collection")
            ->assertOk()
            ->assertJsonCount(0, 'data.media');
    }

    public function test_collection_requires_an_existing_media_id(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('media_id');
    }
}
