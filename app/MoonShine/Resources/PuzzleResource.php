<?php

declare(strict_types=1);

namespace App\MoonShine\Resources;

use App\Models\Puzzle;
use Illuminate\Validation\Rule;
use MoonShine\Laravel\Enums\Action;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Json;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

#[Icon('squares-2x2')]
#[Group('Приложение')]
#[Order(2)]
class PuzzleResource extends ModelResource
{
    protected string $model = Puzzle::class;

    protected string $column = 'title';

    public function getTitle(): string
    {
        return 'Головоломки';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make('Название', 'title')->sortable(),
            Text::make('Slug', 'slug')->sortable(),
            Text::make('Статус', 'status')->badge(),
            Number::make('Сложность', 'difficulty')->sortable(),
            Number::make('Размер поля', 'board_size')->sortable(),
            Number::make('Ячеек', 'cells_count')->sortable(),
            Switcher::make('Главная', 'is_featured'),
            Date::make('Создана', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function detailFields(): iterable
    {
        return [
            ...$this->indexFields(),
            Textarea::make('Описание', 'description'),
            Json::make('Шаблон поля', 'board_data'),
            Json::make('Правильный ответ', 'solution_data'),
        ];
    }

    protected function formFields(): iterable
    {
        return [
            Box::make([
                ID::make(),
                Text::make('Название', 'title')->required(),
                Text::make('Slug', 'slug')->required(),
                Select::make('Статус', 'status')
                    ->options([
                        'draft' => 'Черновик',
                        'published' => 'Опубликована',
                        'archived' => 'Архив',
                    ])
                    ->required(),
                Number::make('Сложность', 'difficulty')->min(1)->max(5)->required(),
                Number::make('Размер поля', 'board_size')->min(2)->max(20)->required(),
                Number::make('Ячеек', 'cells_count')->min(0)->required(),
                Switcher::make('Показывать на главной', 'is_featured'),
                Textarea::make('Описание', 'description'),
                Json::make('Шаблон поля', 'board_data'),
                Json::make('Правильный ответ', 'solution_data'),
            ]),
        ];
    }

    protected function rules($item): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:255', Rule::unique('puzzles', 'slug')->ignoreModel($item),
            ],
            'status' => ['required', 'in:draft,published,archived'],
            'difficulty' => ['required', 'integer', 'min:1', 'max:5'],
            'board_size' => ['required', 'integer', 'min:2', 'max:20'],
            'cells_count' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'board_data' => ['nullable', 'array'],
            'solution_data' => ['nullable', 'array'],
            'is_featured' => ['boolean'],
        ];
    }

    protected function search(): array
    {
        return ['id', 'title', 'slug', 'status'];
    }
}
