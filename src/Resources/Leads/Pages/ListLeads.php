<?php

declare(strict_types=1);

namespace Agenciafmd\Leads\Resources\Leads\Pages;

use Agenciafmd\Leads\Exports\LeadExporter;
use Agenciafmd\Leads\Resources\Leads\LeadResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;
use Override;

final class ListLeads extends ListRecords
{
    #[Override]
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(LeadExporter::class)
                ->label(__('Export')),
            CreateAction::make(),
        ];
    }
}
