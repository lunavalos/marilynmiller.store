<?php

namespace App\Filament\Resources\BeforeAfterResource\Pages;

use App\Filament\Resources\BeforeAfterResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBeforeAfter extends CreateRecord
{
    protected static string $resource = BeforeAfterResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
