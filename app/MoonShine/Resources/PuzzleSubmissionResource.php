<?php

declare(strict_types=1);

namespace App\MoonShine\Resources;

use App\Models\PuzzleSubmission;
use MoonShine\Laravel\Enums\Action;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Json;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

#[Icon('eye')]
#[Group('Приложение')]
#[Order(3)]
class PuzzleSubmissionResource extends ModelResource
{
    protected string $model = PuzzleSubmission::class;

    protected string $column = 'author_name';

    public function getTitle(): string
    {
        return 'Ответы на головоломки';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::CREATE, Action::MODIFY);
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make('Автор', 'author_name')->sortable(),
            Text::make('Головоломка', 'puzzle.title'),
            Switcher::make('Верно', 'is_correct'),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function detailFields(): iterable
    {
        return [
            ...$this->indexFields(),
            Textarea::make('Заметки', 'notes'),
            Json::make('Ответ', 'answer_data'),
        ];
    }

    protected function formFields(): iterable
    {
        return $this->detailFields();
    }

    protected function search(): array
    {
        return ['id', 'author_name', 'notes'];
    }
}
