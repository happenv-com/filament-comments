<?php

declare(strict_types=1);

namespace Happenv\FilamentComments\Filament\MentionProviders;

use Filament\Forms\Components\RichEditor\MentionProvider;
use Happenv\FilamentComments\Contracts\ProvidesMentions;
use Happenv\FilamentComments\Support\AuthorModel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class UserMentionProvider implements ProvidesMentions
{
    public static function make(string $char = '@'): MentionProvider
    {
        return (new self)->provide($char);
    }

    public function provide(string $char = '@'): MentionProvider
    {
        $userModel = AuthorModel::resolve();

        return MentionProvider::make($char)
            ->getSearchResultsUsing(fn (string $search): array => $userModel::query()
                ->where('name', 'like', sprintf('%%%s%%', $search))
                ->orderBy('name')
                ->limit(10)
                ->pluck('name', 'id')
                ->all())
            ->getLabelsUsing(fn (array $ids): array => $userModel::query()
                ->whereIn('id', self::possibleKeys($userModel, $ids))
                ->pluck('name', 'id')
                ->all());
    }

    /**
     * Leaves out the ids that can not be a user's key. A comment may hold any id, and a database with strict column
     * types refuses a query that compares a key with a value of another form, instead of finding no user.
     *
     * @param  class-string<Model>  $userModel
     * @param  array<int|string>  $ids
     * @return list<int|string>
     */
    private static function possibleKeys(string $userModel, array $ids): array
    {
        $isUuid = in_array(HasUuids::class, class_uses_recursive($userModel), true);
        $isInteger = ! $isUuid && (new $userModel)->getKeyType() === 'int';

        return array_values(array_filter($ids, fn (int | string $id): bool => match (true) {
            $isUuid => Str::isUuid((string) $id),
            $isInteger => filter_var($id, FILTER_VALIDATE_INT) !== false,
            default => true,
        }));
    }
}
