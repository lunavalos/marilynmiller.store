<?php

namespace App\Filament\Pages;

use App\Models\WebsiteContent as ContentModel;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class MyStoryContent extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationGroup = 'Website Content';

    protected static ?string $title = 'My Story Section';

    protected static ?string $navigationLabel = 'My Story';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.content-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function mount(): void
    {
        $content = ContentModel::first();
        if ($content && $content->about) {
            $this->form->fill($content->about);
        } else {
            $this->form->fill();
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Header & Profile Image')
                    ->description('Leave any field blank to keep the default landing page text or image.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('eyebrow')
                                ->label('Eyebrow Text (EN)')
                                ->placeholder('My Story')
                                ->maxLength(255),
                            TextInput::make('eyebrow_es')
                                ->label('Eyebrow Text (ES)')
                                ->placeholder('Mi Historia')
                                ->maxLength(255),
                            TextInput::make('title')
                                ->label('Title — Line 1 (EN)')
                                ->placeholder("Hi, I'm Marilyn")
                                ->maxLength(255),
                            TextInput::make('title_es')
                                ->label('Title — Line 1 (ES)')
                                ->placeholder('Hola, soy Marilyn')
                                ->maxLength(255),
                            TextInput::make('title_accent')
                                ->label('Title — Line 2 Script Accent (EN)')
                                ->placeholder('— and I get it.')
                                ->helperText('Shown on a second line in cursive teal script.')
                                ->maxLength(255),
                            TextInput::make('title_accent_es')
                                ->label('Title — Line 2 Script Accent (ES)')
                                ->placeholder('— y yo lo entiendo.')
                                ->helperText('Se muestra en una segunda línea en estilo cursivo.')
                                ->maxLength(255),
                            TextInput::make('badge_label')
                                ->label('Image Badge Subtitle (EN)')
                                ->placeholder('FOUNDER OF MILLYFIT')
                                ->maxLength(255),
                            TextInput::make('badge_label_es')
                                ->label('Image Badge Subtitle (ES)')
                                ->placeholder('FUNDADORA DE MILLYFIT')
                                ->maxLength(255),
                            TextInput::make('badge_name')
                                ->label('Image Badge Name (EN)')
                                ->placeholder('Marilyn Miller, B.S., Specialist')
                                ->maxLength(255),
                            TextInput::make('badge_name_es')
                                ->label('Image Badge Name (ES)')
                                ->placeholder('Marilyn Miller, Lic., Especialista')
                                ->maxLength(255),
                            FileUpload::make('image')
                                ->label('Profile Image')
                                ->image()
                                ->directory('about')
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Story Paragraphs & Quote')
                    ->schema([
                        Grid::make(2)->schema([
                            Textarea::make('p1')
                                ->label('Paragraph 1 (EN)')
                                ->rows(3),
                            Textarea::make('p1_es')
                                ->label('Paragraph 1 (ES)')
                                ->rows(3),
                            Textarea::make('p2')
                                ->label('Paragraph 2 (EN)')
                                ->rows(3),
                            Textarea::make('p2_es')
                                ->label('Paragraph 2 (ES)')
                                ->rows(3),
                            Textarea::make('p3')
                                ->label('Paragraph 3 (EN)')
                                ->rows(3),
                            Textarea::make('p3_es')
                                ->label('Paragraph 3 (ES)')
                                ->rows(3),
                            Textarea::make('quote')
                                ->label('Highlighted Quote (EN)')
                                ->rows(2),
                            Textarea::make('quote_es')
                                ->label('Highlighted Quote (ES)')
                                ->rows(2),
                            Textarea::make('p4')
                                ->label('Paragraph 4 (EN)')
                                ->rows(3),
                            Textarea::make('p4_es')
                                ->label('Paragraph 4 (ES)')
                                ->rows(3),
                            TextInput::make('btn')
                                ->label('CTA Button Text (EN)')
                                ->placeholder('Join the Community')
                                ->maxLength(255),
                            TextInput::make('btn_es')
                                ->label('CTA Button Text (ES)')
                                ->placeholder('Únete a la Comunidad')
                                ->maxLength(255),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        $content = ContentModel::first() ?? new ContentModel;
        $content->about = $this->form->getState();
        $content->save();

        Notification::make()
            ->success()
            ->title('My Story content saved successfully')
            ->send();
    }
}
