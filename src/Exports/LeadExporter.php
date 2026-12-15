<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Exports;

use Agenciafmd\Admix\Exports\Concerns\DefaultNotificationAndFileName;
use Agenciafmd\Leads\Models\Lead;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Override;

final class LeadExporter extends Exporter
{
    use DefaultNotificationAndFileName;

    #[Override]
    protected static ?string $model = Lead::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')
                ->label(__('Name')),
            ExportColumn::make('email')
                ->label(__('Email')),
            ExportColumn::make('phone')
                ->label(__('Phone')),
            ExportColumn::make('source')
                ->label(__('Source')),
            ExportColumn::make('description')
                ->label(__('Message')),
            ExportColumn::make('fields')
                ->label(__('Fields'))
                ->state(static fn (Lead $record): string => collect($record->fields ?? [])
                    ->map(static fn (mixed $value, string $key): string => "{$key}: {$value}")
                    ->implode("\n")),
            ExportColumn::make('is_active')
                ->label(__('Is active'))
                ->formatStateUsing(fn (string $state): string => match ($state) {
                    '1' => __('Yes'),
                    default => __('No'),
                }),
            ExportColumn::make('created_at')
                ->label(__('Created at')),
        ];
    }
}
