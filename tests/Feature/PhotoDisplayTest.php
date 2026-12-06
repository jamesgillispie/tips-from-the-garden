<?php

namespace Tests\Feature;

use App\Mail\ArticleReady;
use App\Models\Article;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Imagick;
use Tests\TestCase;

class PhotoDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('pipeline.photos.disk'));
    }

    public function test_the_first_photo_is_the_cover_and_the_rest_follow_two_story_paragraphs(): void
    {
        $article = $this->makeArticleWithPhoto();
        $article->update(['body_md' => "## June notes\n\nThe café roses opened.\n\n> A quoted paragraph.\n\nThe **second** bed.\n\n- Mulch\n- Water"]);
        $article->submission->transcript()->create([
            'raw_text' => "First spoken line.\nThen <another> thought.",
            'transcriber' => 'whisper_cpp',
        ]);
        $photos = $article->submission->photos();
        $cover = $photos->first();
        $second = $photos->create(['path' => 'two.jpg', 'thumb_path' => 'two_thumb.jpg']);
        $third = $photos->create(['path' => 'three.jpg', 'thumb_path' => 'three_thumb.jpg']);
        $src = fn ($photo) => 'src="'.route('articles.photo', [$article->download_token, $photo]).'"';

        $this->get($article->publicUrl())
            ->assertOk()
            ->assertSeeInOrder([
                $src($cover), '<h2>June notes</h2>', 'café roses', '</blockquote>',
                'The <strong>second</strong> bed.', $src($second), $src($third), '<li>Mulch</li>',
            ], escape: false)
            ->assertSee('What you said')
            ->assertSee('First spoken line.')
            ->assertSee('Then <another> thought.')
            ->assertSee('Recorded here')
            ->assertSee('Sign in and add writing samples');
    }

    public function test_inline_photos_follow_all_blocks_when_the_story_has_only_one_paragraph(): void
    {
        $article = $this->makeArticleWithPhoto();
        $article->update(['body_md' => "One paragraph.\n\n- Last task"]);
        $photo = $article->submission->photos()->create(['path' => 'two.jpg', 'thumb_path' => 'two_thumb.jpg']);

        $this->get($article->publicUrl())->assertOk()->assertSeeInOrder([
            'One paragraph.', '</ul>', 'src="'.route('articles.photo', [$article->download_token, $photo]).'"',
        ], escape: false);
    }

    public function test_an_entry_without_photos_or_transcript_has_a_date_cover_and_downloads(): void
    {
        $article = $this->makeArticleWithPhoto(withPhoto: false);
        $article->submission->forceFill(['created_at' => '2025-05-17 09:24:00'])->save();

        $this->get($article->publicUrl())
            ->assertOk()
            ->assertSeeInOrder(['Saturday', 'May 2025', 'The June Beds', 'The tomatoes finally set fruit.'])
            ->assertSee('9:24 am')
            ->assertDontSee('What you said')
            ->assertDontSee('/photo/', escape: false)
            ->assertSee(route('articles.download', [$article->download_token, 'pdf']))
            ->assertSee(route('articles.download', [$article->download_token, 'md']));
    }

    public function test_the_ready_email_bakes_in_photo_urls(): void
    {
        $article = $this->makeArticleWithPhoto();
        $photo = $article->submission->photos->first();

        $mailable = new ArticleReady($article);

        // These URLs live in inboxes forever — the email embeds the thumb and
        // links through to the full photo (ADR 0002).
        $mailable->assertSeeInHtml(route('articles.photo', [
            'token' => $article->download_token,
            'photo' => $photo,
            'size' => 'thumb',
        ]));
        $mailable->assertSeeInHtml(route('articles.photo', [
            'token' => $article->download_token,
            'photo' => $photo,
        ]));
    }

    public function test_the_pdf_download_still_renders_with_photos(): void
    {
        $article = $this->makeArticleWithPhoto();

        $response = $this->get(route('articles.download', [
            'token' => $article->download_token,
            'format' => 'pdf',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    private function makeArticleWithPhoto(bool $withPhoto = true): Article
    {
        $user = User::fromEmail('gardener@example.test');

        $submission = Submission::create([
            'user_id' => $user->id,
            'source' => Submission::SOURCE_RECORD,
            'audio_path' => 'audio/fake.webm',
            'status' => Submission::STATUS_READY,
        ]);

        $article = $submission->article()->create([
            'title' => 'The June Beds',
            'body_md' => 'The tomatoes finally set fruit.',
            'user_id' => $user->id,
            'published' => true,
        ]);

        if ($withPhoto) {
            $image = new Imagick;
            $image->newImage(64, 48, 'green');
            $image->setImageFormat('jpeg');
            $bytes = $image->getImageBlob();

            $disk = Storage::disk(config('pipeline.photos.disk'));
            $disk->put('photos/one.jpg', $bytes);
            $disk->put('photos/one_thumb.jpg', $bytes);

            $submission->photos()->create([
                'path' => 'photos/one.jpg',
                'thumb_path' => 'photos/one_thumb.jpg',
            ]);
        }

        return $article->fresh();
    }
}
