<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_can_be_created_updated_shown_and_deleted(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $headers = $this->bearerHeadersFor($creator);
        $createResponse = $this->postJson('/api/creator/studio/media', [
            'title' => 'Aurora Archive',
            'type' => 'anime',
            'genre' => 'Fantasy',
            'rating' => 8.5,
            'release_year' => 2025,
            'total_episodes' => 12,
            'studio' => 'Northstar Studio',
        ], $headers);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.title', 'Aurora Archive')
            ->assertJsonPath('data.type', 'anime');

        $mediaId = $createResponse->json('data.id');

        $this->patchJson("/api/creator/studio/media/{$mediaId}", ['title' => 'Aurora Archive: Redux'], $headers)
            ->assertOk()
            ->assertJsonPath('data.title', 'Aurora Archive: Redux');

        $this->getJson("/api/media/{$mediaId}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Aurora Archive: Redux')
            ->assertJsonPath('data.poster_url', null)
            ->assertJsonMissingPath('data.users');

        $this->deleteJson("/api/creator/studio/media/{$mediaId}", [], $headers)->assertNoContent();
        $this->getJson("/api/media/{$mediaId}")->assertNotFound();
    }

    public function test_media_title_is_required_and_unique(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $headers = $this->bearerHeadersFor($creator);
        Media::factory()->create(['title' => 'Existing Title']);

        $this->postJson('/api/creator/studio/media', ['type' => 'anime'], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->postJson('/api/creator/studio/media', [
            'title' => 'Existing Title',
            'type' => 'manga',
        ], $headers)->assertUnprocessable()->assertJsonValidationErrors('title');
    }

    public function test_media_update_allows_its_own_title_but_rejects_another_media_title(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $headers = $this->bearerHeadersFor($creator);
        $media = Media::factory()->create(['title' => 'First Title']);
        Media::factory()->create(['title' => 'Second Title']);

        $this->patchJson("/api/creator/studio/media/{$media->id}", ['title' => 'First Title'], $headers)
            ->assertOk()
            ->assertJsonPath('data.title', 'First Title');

        $this->patchJson("/api/creator/studio/media/{$media->id}", ['title' => 'Second Title'], $headers)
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
            ->assertJsonMissingPath('data.users');
    }

    public function test_user_can_add_list_and_remove_collection_media(): void
    {
        $user = User::factory()->create();
        $headers = $this->bearerHeadersFor($user);
        $media = Media::factory()->create();

        $this->getJson("/api/users/{$user->id}", $headers)
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id], $headers)
            ->assertCreated()
            ->assertJsonPath('data.media.0.id', $media->id);

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id], $headers)
            ->assertStatus(409);

        $this->getJson("/api/users/{$user->id}/collection", $headers)
            ->assertOk()
            ->assertJsonPath('data.media.0.id', $media->id);

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}", [], $headers)
            ->assertNoContent();

        $this->getJson("/api/users/{$user->id}/collection", $headers)
            ->assertOk()
            ->assertJsonCount(0, 'data.media');
    }

    public function test_collection_requires_an_existing_media_id(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => 999], $this->bearerHeadersFor($user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('media_id');
    }

    public function test_user_cannot_access_another_users_collection(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $headers = $this->bearerHeadersFor($otherUser);

        $this->getJson("/api/users/{$owner->id}/collection", $headers)->assertForbidden();
        $this->postJson("/api/users/{$owner->id}/collection", ['media_id' => 1], $headers)->assertForbidden();
    }

    public function test_media_writes_require_a_creator_role(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $this->postJson('/api/media', [
            'title' => 'Unauthenticated Entry',
            'type' => 'anime',
        ])->assertUnauthorized();

        $this->postJson('/api/creator/studio/media', [
            'title' => 'Unauthorized Entry',
            'type' => 'anime',
        ], $this->bearerHeadersFor($user))->assertForbidden();

        $headers = $this->bearerHeadersFor($user);
        $this->patchJson("/api/creator/studio/media/{$media->id}", ['genre' => 'Denied'], $headers)
            ->assertForbidden();
        $this->deleteJson("/api/creator/studio/media/{$media->id}", [], $headers)
            ->assertForbidden();
        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }

    public function test_creator_can_upload_a_public_poster_and_invalid_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $creator = User::factory()->create(['role' => 'creator']);
        $media = Media::factory()->create();
        $headers = $this->bearerHeadersFor($creator);

        $response = $this->post("/api/creator/studio/media/{$media->id}/poster", [
            'poster' => UploadedFile::fake()->image('cover.webp'),
        ], $headers)->assertOk();

        $media->refresh();
        $this->assertNotNull($media->poster_path);
        Storage::disk('public')->assertExists($media->poster_path);
        $response->assertJsonPath('data.poster_url', Storage::disk('public')->url($media->poster_path));

        $this->post("/api/creator/studio/media/{$media->id}/poster", [
            'poster' => UploadedFile::fake()->create('cover.gif', 20, 'image/gif'),
        ], $headers + ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('poster');

        $this->post("/api/creator/studio/media/{$media->id}/poster", [
            'poster' => UploadedFile::fake()->create('large.jpg', 5121, 'image/jpeg'),
        ], $headers + ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('poster');
    }

    public function test_user_cannot_upload_a_poster(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create();

        $this->post("/api/creator/studio/media/{$media->id}/poster", [
            'poster' => UploadedFile::fake()->image('cover.jpg'),
        ], $this->bearerHeadersFor($user))->assertForbidden();
    }
}
