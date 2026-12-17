<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

trait HasBackHeaderAction
{
    protected function backHeaderAction(?string $url = null, string $label = 'Back'): Action
    {
        return Action::make('back')
            ->label($label)
            ->icon(Heroicon::OutlinedArrowLeft)
            ->color('gray')
            ->url($url ?? $this->resolveBackUrl());
    }

    /**
     * @param  array<int, Action>  $actions
     * @return array<int, Action>
     */
    protected function withBackHeaderAction(array $actions = [], ?string $url = null, string $label = 'Back'): array
    {
        return [$this->backHeaderAction($url, $label), ...$actions];
    }

    protected function resolveBackUrl(): string
    {
        if (method_exists(static::class, 'getResource') && static::getResource()) {
            return static::getResource()::getUrl('index');
        }

        return filament()->getUrl();
    }
}
