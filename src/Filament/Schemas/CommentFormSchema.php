<?php

declare(strict_types=1);

namespace Happenv\FilamentComments\Filament\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Happenv\FilamentComments\Contracts\ConfiguresCommentForm;
use Happenv\FilamentComments\Enums\CommentFormat;
use Happenv\FilamentComments\Livewire\CommentsList;
use Happenv\FilamentComments\Support\CommentsSettings;
use Happenv\FilamentComments\View\CommentsIconAlias;
use Livewire\Component as LivewireComponent;

class CommentFormSchema implements ConfiguresCommentForm
{
    public static function configure(Schema $schema, CommentsSettings $settings): Schema
    {
        $mentions = array_map(
            static fn (string $provider): MentionProvider => $provider::make(),
            $settings->mentionProviders,
        );

        $input = match ($settings->format) {
            CommentFormat::Html => static::htmlFormatInput($settings->contentField, $mentions),
            CommentFormat::Markdown => static::markdownFormatInput($settings->contentField),
        };

        return $schema
            ->components([
                $input,
                Actions::make([
                    Action::make('submit')
                        ->label(__('happenv-filament-comments::comments.submit'))
                        ->icon(FilamentIcon::resolve(CommentsIconAlias::FORM_SUBMIT) ?? Heroicon::PaperAirplane)
                        ->action('submitComment'),
                ])->alignEnd(),
            ]);
    }

    /**
     * @param  list<MentionProvider>  $mentions
     */
    public static function htmlFormatInput(string $contentField, array $mentions): RichEditor
    {
        $input = RichEditor::make($contentField)
            ->hiddenLabel()
            ->placeholder(__('happenv-filament-comments::comments.add_comment_placeholder'))
            ->toolbarButtons([
                'bold',
                'italic',
                'strike',
                'link',
                'bulletList',
                'orderedList',
                'codeBlock',
                'blockquote',
            ])
            ->required()
            ->mentions($mentions);

        // The first releases of Filament 4.5 and 5.0 do not have this check.
        // @phpstan-ignore function.alreadyNarrowedType
        if (method_exists($input, 'preventFileAttachmentPathTampering')) {
            $input->preventFileAttachmentPathTampering(
                allowFilePathUsing: static fn (string $file, LivewireComponent $livewire): bool => $livewire instanceof CommentsList
                    && in_array($file, $livewire->quotedImages, true),
            );
        }

        return $input;
    }

    public static function markdownFormatInput(string $contentField): MarkdownEditor
    {
        return MarkdownEditor::make($contentField)
            ->hiddenLabel()
            ->placeholder(__('happenv-filament-comments::comments.add_comment_placeholder'))
            ->required();
    }
}
