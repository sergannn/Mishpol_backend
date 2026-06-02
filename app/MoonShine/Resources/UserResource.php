<?php

declare(strict_types=1);

namespace App\MoonShine\Resources;

use App\Models\User;
use Illuminate\Validation\Rule;
use MoonShine\Laravel\Enums\Action;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Password;
use MoonShine\UI\Fields\Text;

#[Icon('users')]
#[Group('Приложение')]
#[Order(1)]
class UserResource extends ModelResource
{
    protected string $model = User::class;

    protected string $column = 'name';

    public function getTitle(): string
    {
        return 'Пользователи';
    }

    protected function activeActions(): ListOf
    {
        return parent::activeActions()->except(Action::VIEW);
    }

    protected function indexFields(): iterable
    {
        return [
            ID::make()->sortable(),
            Text::make('Имя', 'name')->sortable(),
            Email::make('Email', 'email')->sortable(),
            Date::make('Создан', 'created_at')->format('d.m.Y H:i')->sortable(),
        ];
    }

    protected function detailFields(): iterable
    {
        return $this->indexFields();
    }

    protected function formFields(): iterable
    {
        return [
            Box::make([
                ID::make(),
                Text::make('Имя', 'name')->required(),
                Email::make('Email', 'email')->required(),
                Password::make('Пароль', 'password')->eye(),
            ]),
        ];
    }

    protected function rules($item): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignoreModel($item),
            ],
            'password' => $item->exists ? ['nullable', 'min:6'] : ['required', 'min:6'],
        ];
    }

    protected function search(): array
    {
        return ['id', 'name', 'email'];
    }

    protected function beforeCreating(mixed $item): mixed
    {
        if (! empty($item->password)) {
            $item->password = bcrypt((string) $item->password);
        }

        return $item;
    }

    protected function beforeUpdating(mixed $item): mixed
    {
        if (empty($item->password)) {
            unset($item->password);
        } else {
            $item->password = bcrypt((string) $item->password);
        }

        return $item;
    }
}
