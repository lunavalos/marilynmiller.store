<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\PlanResource\Pages;
use App\Models\Plan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PlanResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = Plan::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        if (static::isSubscriber()) {
            return false;
        }

        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('super_admin')) {
            return true;
        }

        $slug = static::getPermissionSlug();

        return $user->can("view_any_{$slug}") || $user->can("view_{$slug}");
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name_en')
                            ->required()
                            ->maxLength(255)
                            ->label('Name (EN)')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set, Get $get): void {
                                if ($operation === 'create' && blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        Forms\Components\TextInput::make('name_es')
                            ->required()
                            ->maxLength(255)
                            ->label('Name (ES)'),
                        Forms\Components\TextInput::make('slug')
                            ->label('Landing URL Slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->prefix('millyfit.pro/plans/')
                            ->helperText('Unique URL for marketing campaigns targeting this plan.'),
                        Forms\Components\TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('$')
                            ->label('Price (USD)'),
                        Forms\Components\Select::make('billing_cycle')
                            ->required()
                            ->options([
                                'one-time' => 'One-Time',
                                'every_4_weeks' => 'Every 4 Weeks (28 days)',
                                'monthly' => 'Monthly',
                                'annual' => 'Annual',
                            ])
                            ->default('monthly')
                            ->label('Billing Cycle'),
                        Forms\Components\TextInput::make('stripe_payment_link')
                            ->url()
                            ->maxLength(255)
                            ->label('Stripe Payment Link (buy.stripe.com/...)'),
                    ])->columns(2),

                Forms\Components\Section::make('Descriptions')
                    ->schema([
                        Forms\Components\Textarea::make('description_en')
                            ->label('Description (EN)')
                            ->rows(3),
                        Forms\Components\Textarea::make('description_es')
                            ->label('Description (ES)')
                            ->rows(3),
                    ])->columns(2),

                Forms\Components\Section::make('Features')
                    ->description('Highlighted as eye-catching feature cards on this plan\'s dedicated landing page.')
                    ->schema([
                        Forms\Components\Repeater::make('features')
                            ->schema([
                                Forms\Components\TextInput::make('feature_en')->required()->label('Feature (EN)'),
                                Forms\Components\TextInput::make('feature_es')->required()->label('Feature (ES)'),
                            ])
                            ->columns(2)
                            ->defaultItems(1),
                    ]),

                Forms\Components\Section::make('Dedicated Landing Page')
                    ->description('Customize the hero banner and call-to-action for this plan\'s standalone campaign URL.')
                    ->icon('heroicon-o-megaphone')
                    ->collapsible()
                    ->schema([
                        Forms\Components\TextInput::make('landing_eyebrow_en')
                            ->label('Hero Eyebrow / Badge (EN)')
                            ->placeholder('e.g. Most Popular Program')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('landing_eyebrow_es')
                            ->label('Hero Eyebrow / Etiqueta (ES)')
                            ->placeholder('ej. Programa Más Popular')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('landing_cta_text_en')
                            ->label('Primary CTA Button (EN)')
                            ->placeholder('e.g. Join Now & Start Today')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('landing_cta_text_es')
                            ->label('Botón Principal CTA (ES)')
                            ->placeholder('ej. Únete Ahora y Comienza Hoy')
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('landing_hero_image')
                            ->label('Hero Banner Image (Optional)')
                            ->image()
                            ->imageEditor()
                            ->directory('plans')
                            ->helperText('Defaults to the main MillyFit hero image if left blank.')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Plan FAQs')
                    ->description('Frequently asked questions shown specifically on this plan\'s landing page.')
                    ->icon('heroicon-o-question-mark-circle')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Repeater::make('faqs')
                            ->schema([
                                Forms\Components\TextInput::make('question_en')
                                    ->required()
                                    ->label('Question (EN)'),
                                Forms\Components\TextInput::make('question_es')
                                    ->label('Question (ES)'),
                                Forms\Components\Textarea::make('answer_en')
                                    ->required()
                                    ->rows(3)
                                    ->label('Answer (EN)'),
                                Forms\Components\Textarea::make('answer_es')
                                    ->rows(3)
                                    ->label('Answer (ES)'),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->defaultItems(0)
                            ->addActionLabel('Add FAQ'),
                    ]),

                Forms\Components\Section::make('Status & Ordering')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->default(true),
                        Forms\Components\Toggle::make('is_featured')
                            ->label('Featured Plan')
                            ->helperText('Highlight this plan on the frontend.')
                            ->default(false),
                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        if (static::isSubscriber()) {
            return $table
                ->contentGrid([
                    'md' => 2,
                    'xl' => 3,
                ])
                ->columns([
                    Tables\Columns\Layout\Stack::make([
                        Tables\Columns\TextColumn::make('id')
                            ->badge()
                            ->color(fn (Plan $record): string => auth()->user()?->plan_id === $record->id ? 'success' : 'gray')
                            ->formatStateUsing(fn (Plan $record): string => auth()->user()?->plan_id === $record->id ? 'Your Current Plan ✓' : match ($record->billing_cycle) {
                                'every_4_weeks' => 'Every 4 Weeks',
                                'one-time' => 'One-Time',
                                'monthly' => 'Monthly',
                                'annual' => 'Annual',
                                default => ucfirst($record->billing_cycle),
                            }),
                        Tables\Columns\TextColumn::make('name_en')
                            ->weight(FontWeight::Bold)
                            ->size(Tables\Columns\TextColumn\TextColumnSize::Large),
                        Tables\Columns\TextColumn::make('price')
                            ->money('usd')
                            ->weight(FontWeight::Bold)
                            ->color('primary')
                            ->suffix(fn (Plan $record): string => ' USD / '.match ($record->billing_cycle) {
                                'every_4_weeks' => '4 weeks',
                                default => $record->billing_cycle,
                            }),
                        Tables\Columns\TextColumn::make('description_en')
                            ->color('gray')
                            ->limit(140),
                    ])->space(2),
                ])
                ->defaultSort('sort_order', 'asc')
                ->actions([
                    Tables\Actions\Action::make('upgrade')
                        ->label(fn (Plan $record): string => auth()->user()?->plan_id === $record->id ? 'Active Plan' : 'Switch to This Plan')
                        ->icon(fn (Plan $record): string => auth()->user()?->plan_id === $record->id ? 'heroicon-m-check-badge' : 'heroicon-m-arrow-up-circle')
                        ->button()
                        ->color(fn (Plan $record): string => auth()->user()?->plan_id === $record->id ? 'success' : 'primary')
                        ->disabled(fn (Plan $record): bool => auth()->user()?->plan_id === $record->id)
                        ->url(fn (Plan $record): ?string => $record->stripe_payment_link, shouldOpenInNewTab: true)
                        ->visible(fn (Plan $record): bool => auth()->user()?->plan_id === $record->id || filled($record->stripe_payment_link)),
                ])
                ->bulkActions([]);
        }

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name_en')
                    ->label('Plan')
                    ->description(fn (Plan $record): ?string => $record->slug ? 'millyfit.pro/plans/'.$record->slug : null)
                    ->searchable(['name_en', 'name_es', 'slug'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')->money('usd')->sortable(),
                Tables\Columns\TextColumn::make('billing_cycle')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'every_4_weeks' => 'Every 4 Weeks (28 days)',
                        'one-time' => 'One-Time',
                        'monthly' => 'Monthly',
                        'annual' => 'Annual',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'every_4_weeks' => 'info',
                        'monthly' => 'primary',
                        'annual' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_featured')->boolean()->label('Featured'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('open_landing')
                    ->label('Landing')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('info')
                    ->url(fn (Plan $record): string => 'https://millyfit.pro/plans/'.$record->slug, shouldOpenInNewTab: true)
                    ->visible(fn (Plan $record): bool => filled($record->slug)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->reorderable('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'edit' => Pages\EditPlan::route('/{record}/edit'),
        ];
    }
}
