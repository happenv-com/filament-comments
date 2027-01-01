<?php

declare(strict_types=1);

use Happenv\FilamentComments\Enums\CommentFormat;
use Happenv\FilamentComments\Filament\Components\Comments;
use Happenv\FilamentComments\Models\Comment;
use Happenv\FilamentComments\Tests\Fixtures\Components\CustomCommentComponent;
use Happenv\FilamentComments\Tests\Fixtures\Components\HtmlInMarkdownCommentComponent;
use Happenv\FilamentComments\Tests\Fixtures\Models\Post;
use Happenv\FilamentComments\Tests\Fixtures\Models\User;

beforeEach(function (): void {
    $this->post = Post::factory()->create();
    $this->author = User::factory()->create(['name' => 'Ada Lovelace']);
});

it('renders html comments as html', function (): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => '<p>Hello <strong>bold</strong></p>']);
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => 'Plain *not markdown* text']);

    commentsList($this->post)
        ->assertSeeHtml('<strong>bold</strong>')
        ->assertSee('*not markdown*', escape: false)
        ->assertDontSeeHtml('<em>not markdown</em>');
});

it('renders markdown comments as markdown', function (): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => 'Hello **bold**']);

    commentsList($this->post, Comments::make()->commentFormat(CommentFormat::Markdown))
        ->assertSeeHtml('<strong>bold</strong>');
});

it('shows html tags written in a markdown comment as text', function (): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => "Use the <mark>inline</mark> tag in **bold**\n\n<section>A block</section>"]);

    commentsList($this->post, Comments::make()->commentFormat(CommentFormat::Markdown))
        ->assertSeeHtml('<strong>bold</strong>')
        ->assertSeeHtml('&lt;mark&gt;inline&lt;/mark&gt;')
        ->assertSeeHtml('&lt;section&gt;A block&lt;/section&gt;');
});

it('renders html tags in a markdown comment when the component allows them', function (): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => 'Use the <mark>inline</mark> tag in **bold**<script>alert(1)</script>']);

    commentsList($this->post, Comments::make()
        ->commentFormat(CommentFormat::Markdown)
        ->commentItemComponent(HtmlInMarkdownCommentComponent::class))
        ->assertSeeHtml('<strong>bold</strong>')
        ->assertSeeHtml('<mark>inline</mark>')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('strips scripts from comment content', function (Comments $comments): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => '<p>Hi</p><script>alert(1)</script><img src=x onerror="alert(2)">']);

    commentsList($this->post, $comments)
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('onerror');
})->with([
    'html' => fn (): Comments => Comments::make(),
    'markdown with html allowed' => fn (): Comments => Comments::make()
        ->commentFormat(CommentFormat::Markdown)
        ->commentItemComponent(HtmlInMarkdownCommentComponent::class),
]);

it('puts no tag from a markdown comment on the page', function (): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => '<p>Hi</p><script>alert(1)</script><img src=x onerror="alert(2)">']);

    commentsList($this->post, Comments::make()->commentFormat(CommentFormat::Markdown))
        ->assertSeeHtml('&lt;p&gt;Hi&lt;/p&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img');
});

it('shows the author name', function (): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)->create();

    commentsList($this->post)->assertSee('Ada Lovelace');
});

it('renders each comment with an anchor for deep links', function (): void {
    $comment = Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)->create();

    commentsList($this->post)->assertSeeHtml('id="comment-comments-' . $comment->getKey() . '"');
});

it('uses a custom comment component', function (): void {
    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)
        ->create(['content' => '<p>Body</p>']);

    commentsList($this->post, Comments::make()->commentItemComponent(CustomCommentComponent::class))
        ->assertSee('CUSTOM:');
});

it('safely embeds the translated copy message in the share action', function (): void {
    app('translator')->addLines(['comments.copied' => "Copied, isn't it?"], 'en', 'happenv-filament-comments');

    Comment::factory()->for($this->post, 'commentable')->withAuthor($this->author)->create();

    commentsList($this->post)->assertDontSeeHtml("'Copied, isn't it?'");
});

it('does not leave debug output in the view', function (): void {
    $view = file_get_contents(__DIR__ . '/../../resources/views/livewire/comments-list.blade.php');

    expect($view)->not->toContain('console.log');
});
