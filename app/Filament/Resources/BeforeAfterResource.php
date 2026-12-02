<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\BeforeAfterResource\Pages;
use App\Models\BeforeAfter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BeforeAfterResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = BeforeAfter::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'Website Content';

    protected static ?string $modelLabel = 'Before & After';

    protected static ?string $pluralModelLabel = 'Before & After';

    protected static ?string $navigationLabel = 'Before & After';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        if (static::isSubscriber()) {
            return false;
        }

        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Transformation Details')
                    ->schema([
                        Forms\Components\TextInput::make('title_en')
                            ->label('Name / Title (EN)')
                            ->placeholder('e.g. Maria G. — 12 Weeks Transformation')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('title_es')
                            ->label('Nombre / Título (ES)')
                            ->placeholder('ej. María G. — Transformación en 12 Semanas')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description_en')
                            ->label('Short Description (EN)')
                            ->rows(3)
                            ->maxLength(500),
                        Forms\Components\Textarea::make('description_es')
                            ->label('Descripción Corta (ES)')
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Before & After Photos')
                    ->description('Upload both photos in a similar aspect ratio for the cleanest comparison slider.')
                    ->schema([
                        Forms\Components\FileUpload::make('before_image')
                            ->label('Before Photo')
                            ->image()
                            ->imageEditor()
                            ->directory('before-after')
                            ->required(),
                        Forms\Components\FileUpload::make('after_image')
                            ->label('After Photo')
                            ->image()
                            ->imageEditor()
                            ->directory('before-after')
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Visibility & Ordering')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Visible on Website')
                            ->default(true),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Order')
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('before_image')
                    ->label('Before')
                    ->square(),
                Tables\Columns\ImageColumn::make('after_image')
                    ->label('After')
                    ->square(),
                Tables\Columns\TextColumn::make('title_en')
                    ->label('Name / Title')
                    ->description(fn (BeforeAfter $record): ?string => $record->description_en)
                    ->searchable(['title_en', 'title_es'])
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Visible'),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBeforeAfters::route('/'),
            'create' => Pages\CreateBeforeAfter::route('/create'),
            'edit' => Pages\EditBeforeAfter::route('/{record}/edit'),
        ];
    }
}
