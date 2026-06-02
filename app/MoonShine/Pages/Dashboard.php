<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\Puzzle;
use App\Models\User;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Laravel\Pages\Page;
use MoonShine\UI\Components\Layout\Box;

class Dashboard extends Page
{
    public function getBreadcrumbs(): array
    {
        return ['#' => $this->getTitle()];
    }

    public function getTitle(): string
    {
        return 'Mishpol Dashboard';
    }

    protected function components(): iterable
    {
        return [
            Box::make([
                'Пользователей приложения: ' . User::query()->count(),
                'Головоломок: ' . Puzzle::query()->count(),
                'Опубликованных головоломок: ' . Puzzle::query()->where('status', 'published')->count(),
                'Главных головоломок: ' . Puzzle::query()->where('is_featured', true)->count(),
            ])->customAttributes(['class' => 'space-y-3 text-lg']),
        ];
    }
}
