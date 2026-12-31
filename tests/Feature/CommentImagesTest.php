<?php

declare(strict_types=1);

use Filament\Forms\Components\RichEditor;
use Happenv\FilamentComments\Models\Comment;
use Happenv\FilamentComments\Tests\Fixtures\Models\Post;
use Happenv\FilamentComments\Tests\Fixtures\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;

beforeEach(function (): void {
    if (! method_exists(RichEditor::class, 'preventFileAttachmentPathTampering')) {
        $this->markTestSkipped('This Filament release does not check the files of images.');
    }

    config(['filament.default_filesystem_disk' => 'local']);
    Storage::fake('local')->put('images/photo.png', 'image');

    $this->post = Post::factory()->create();
    $this->author = User::factory()->create();
    $this->actingAs($this->author);
});

it('does not accept an image of a file the user did not upload', function (): void {
    commentsList($this->post)
        ->set('data.content', '<p>Look</p><img data-id="images/photo.png">')
        ->call('submitComment')
        ->assertHasFormErrors(['content']);

    expect(Comment::query()->count())->toBe(0);
});

it('accepts an image that came with a quoted comment', function (): void {
    $comment = Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => '<p>Look</p><img data-id="images/photo.png">']);

    commentsList($this->post)
        ->call('quoteComment', $comment->getKey())
        ->call('submitComment')
        ->assertHasNoFormErrors();

    expect(Comment::query()->count())->toBe(2)
        ->and(Comment::query()->latest('id')->value('content'))->toContain('data-id="images/photo.png"');
});

it('does not let the browser add to the quoted images', function (): void {
    commentsList($this->post)->set('quotedImages', ['images/photo.png']);
})->throws(CannotUpdateLockedPropertyException::class);
