<?php

declare(strict_types=1);

namespace Happenv\FilamentComments\Tests\Fixtures\Components;

use Happenv\FilamentComments\Filament\Components\Comment;
use Override;

class HtmlInMarkdownCommentComponent extends Comment
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->allowHtmlInMarkdown();
    }
}
