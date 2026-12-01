<?php

namespace App\Filament\Resources\BlogPostResource\Pages;

use App\Filament\Resources\BlogPostResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewBlogPost extends ViewRecord
{
    protected static string $resource = BlogPostResource::class;

    protected static string $view = 'filament.resources.blog-post-resource.pages.view-blog-post';

    public string $lang = 'en';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $preferred = auth()->user()?->preferred_language ?? 'en';
        $this->lang = $preferred === 'es' && filled($this->record->content_es ?: $this->record->title_es)
            ? 'es'
            : 'en';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn (): bool => BlogPostResource::canEdit($this->record)),
        ];
    }
}
