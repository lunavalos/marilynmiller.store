<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\BlogPostResource\Pages;
use App\Models\BlogPost;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogPostResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = BlogPost::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $modelLabel = 'Blog Post';

    protected static ?string $pluralModelLabel = 'Blog Posts';

    protected static ?string $slug = 'blog-posts';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return static::isSubscriber() ? 'E-Learning' : 'Website Content';
    }

    public static function getNavigationLabel(): string
    {
        return static::isSubscriber() ? 'Blog & Recipes' : 'Blog';
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (static::isSubscriber()) {
            return (bool) $user->is_active;
        }

        $slug = static::getPermissionSlug();

        return $user->can("view_any_{$slug}") || $user->can("view_{$slug}");
    }

    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (static::isSubscriber()) {
            return (bool) $user->is_active;
        }

        $slug = static::getPermissionSlug();

        return $user->can("view_{$slug}") || $user->can("view_any_{$slug}");
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('author');

        if (static::isSubscriber()) {
            $query->accessibleByMember(auth()->user()?->plan_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Tabs::make('Content Translations')
                            ->tabs([
                                Forms\Components\Tabs\Tab::make('English')
                                    ->icon('heroicon-o-language')
                                    ->schema([
                                        Forms\Components\TextInput::make('title_en')
                                            ->label('Title (EN)')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set, Get $get): void {
                                                if ($operation === 'create' && blank($get('slug')) && filled($state)) {
                                                    $set('slug', Str::slug($state));
                                                }
                                            }),
                                        Forms\Components\Textarea::make('excerpt_en')
                                            ->label('Excerpt / Summary (EN)')
                                            ->rows(3)
                                            ->maxLength(500)
                                            ->helperText('Short summary shown in blog cards and previews.'),
                                        Forms\Components\RichEditor::make('content_en')
                                            ->label('Article Content (EN)')
                                            ->fileAttachmentsDisk('public')
                                            ->fileAttachmentsDirectory('blog/attachments')
                                            ->toolbarButtons([
                                                'attachFiles',
                                                'blockquote',
                                                'bold',
                                                'bulletList',
                                                'h2',
                                                'h3',
                                                'italic',
                                                'link',
                                                'orderedList',
                                                'redo',
                                                'strike',
                                                'underline',
                                                'undo',
                                            ])
                                            ->columnSpanFull(),
                                    ]),
                                Forms\Components\Tabs\Tab::make('Español')
                                    ->icon('heroicon-o-globe-americas')
                                    ->schema([
                                        Forms\Components\TextInput::make('title_es')
                                            ->label('Título (ES)')
                                            ->maxLength(255),
                                        Forms\Components\Textarea::make('excerpt_es')
                                            ->label('Extracto / Resumen (ES)')
                                            ->rows(3)
                                            ->maxLength(500)
                                            ->helperText('Resumen corto mostrado en las tarjetas del blog.'),
                                        Forms\Components\RichEditor::make('content_es')
                                            ->label('Contenido del Artículo (ES)')
                                            ->fileAttachmentsDisk('public')
                                            ->fileAttachmentsDirectory('blog/attachments')
                                            ->toolbarButtons([
                                                'attachFiles',
                                                'blockquote',
                                                'bold',
                                                'bulletList',
                                                'h2',
                                                'h3',
                                                'italic',
                                                'link',
                                                'orderedList',
                                                'redo',
                                                'strike',
                                                'underline',
                                                'undo',
                                            ])
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Forms\Components\Section::make('SEO Optimization')
                            ->description('Optimize how this article appears in Google search results and social media previews.')
                            ->icon('heroicon-o-magnifying-glass-circle')
                            ->collapsible()
                            ->collapsed(fn (string $operation): bool => $operation === 'create')
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('seo_title_en')
                                            ->label('SEO Title (EN)')
                                            ->maxLength(70)
                                            ->helperText('Recommended: 50–60 characters. Defaults to article title if left blank.'),
                                        Forms\Components\TextInput::make('seo_title_es')
                                            ->label('SEO Title (ES)')
                                            ->maxLength(70)
                                            ->helperText('Recomendado: 50–60 caracteres. Usa el título si se deja vacío.'),
                                        Forms\Components\Textarea::make('seo_description_en')
                                            ->label('Meta Description (EN)')
                                            ->rows(3)
                                            ->maxLength(160)
                                            ->helperText('Recommended: 120–160 characters. Defaults to excerpt if blank.'),
                                        Forms\Components\Textarea::make('seo_description_es')
                                            ->label('Meta Description (ES)')
                                            ->rows(3)
                                            ->maxLength(160)
                                            ->helperText('Recomendado: 120–160 caracteres. Usa el extracto si se deja vacío.'),
                                    ]),
                                Forms\Components\TextInput::make('seo_keywords')
                                    ->label('Meta Keywords')
                                    ->placeholder('healthy recipes, protein breakfast, women strength training')
                                    ->helperText('Comma-separated keywords relevant to this post.')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('canonical_url')
                                    ->label('Canonical URL (Optional)')
                                    ->url()
                                    ->placeholder('https://millyfit.pro/blog/your-post-slug')
                                    ->maxLength(255),
                                Forms\Components\FileUpload::make('og_image')
                                    ->label('Social Share Image / Open Graph (Optional)')
                                    ->image()
                                    ->directory('blog/og')
                                    ->helperText('Recommended: 1200×630px. Defaults to Featured Image if blank.'),
                                Forms\Components\Toggle::make('noindex')
                                    ->label('Prevent search engine indexing (noindex)')
                                    ->helperText('Private posts are automatically hidden from public search engines.')
                                    ->default(false),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Featured Image')
                            ->schema([
                                Forms\Components\FileUpload::make('featured_image')
                                    ->label('Featured Image')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('blog')
                                    ->hiddenLabel(),
                            ]),

                        Forms\Components\Section::make('Visibility & Publishing')
                            ->schema([
                                Forms\Components\TextInput::make('slug')
                                    ->label('URL Slug')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->helperText('Used in the article URL: /blog/your-slug'),
                                Forms\Components\Select::make('category')
                                    ->label('Category')
                                    ->options(BlogPost::CATEGORIES)
                                    ->default('nutrition')
                                    ->required(),
                                Forms\Components\Select::make('visibility')
                                    ->label('Visibility')
                                    ->options([
                                        'public' => 'Public (Website & Members)',
                                        'private' => 'Private (Members Dashboard Only)',
                                    ])
                                    ->default('public')
                                    ->required()
                                    ->live()
                                    ->helperText('Choose Public to show on millyfit.pro/blog, or Private for active members only.'),
                                Forms\Components\Select::make('plans')
                                    ->relationship('plans', 'name_en')
                                    ->multiple()
                                    ->preload()
                                    ->label('Restrict to Plans (Optional)')
                                    ->helperText('Leave empty so all active members can read this private post.')
                                    ->visible(fn (Get $get): bool => $get('visibility') === 'private'),
                                Forms\Components\Toggle::make('is_published')
                                    ->label('Published')
                                    ->default(false)
                                    ->live(),
                                Forms\Components\DateTimePicker::make('published_at')
                                    ->label('Publish Date')
                                    ->helperText('Leave blank to publish immediately when Published is enabled.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        if (static::isSubscriber()) {
            $isEs = (auth()->user()?->preferred_language ?? 'en') === 'es';

            return $table
                ->contentGrid([
                    'md' => 2,
                    'xl' => 3,
                ])
                ->columns([
                    Tables\Columns\Layout\Stack::make([
                        Tables\Columns\ImageColumn::make('featured_image')
                            ->height('180px')
                            ->extraImgAttributes(['class' => 'w-full object-cover rounded-lg mb-3']),
                        Tables\Columns\Layout\Split::make([
                            Tables\Columns\TextColumn::make('category')
                                ->badge()
                                ->color('primary')
                                ->formatStateUsing(fn (?string $state): string => match ($state) {
                                    'recipes' => $isEs ? 'Recetas' : 'Recipes',
                                    'nutrition' => $isEs ? 'Nutrición' : 'Nutrition',
                                    'fitness' => $isEs ? 'Ejercicio' : 'Fitness',
                                    'wellness' => $isEs ? 'Bienestar' : 'Wellness',
                                    default => ucfirst((string) $state),
                                }),
                            Tables\Columns\TextColumn::make('visibility')
                                ->badge()
                                ->color(fn (string $state): string => $state === 'private' ? 'warning' : 'success')
                                ->formatStateUsing(fn (string $state): string => $state === 'private'
                                    ? ($isEs ? 'Exclusivo Miembros' : 'Members Only')
                                    : ($isEs ? 'Público' : 'Public'))
                                ->grow(false),
                        ]),
                        Tables\Columns\TextColumn::make('title_en')
                            ->weight(FontWeight::Bold)
                            ->size(Tables\Columns\TextColumn\TextColumnSize::Large)
                            ->formatStateUsing(fn (BlogPost $record): string => $isEs
                                ? ($record->title_es ?: $record->title_en)
                                : $record->title_en)
                            ->searchable(['title_en', 'title_es']),
                        Tables\Columns\TextColumn::make('excerpt_en')
                            ->color('gray')
                            ->formatStateUsing(fn (BlogPost $record): ?string => $isEs
                                ? ($record->excerpt_es ?: $record->excerpt_en)
                                : $record->excerpt_en)
                            ->limit(120),
                        Tables\Columns\TextColumn::make('published_at')
                            ->date('M d, Y')
                            ->color('gray')
                            ->size(Tables\Columns\TextColumn\TextColumnSize::ExtraSmall),
                    ])->space(2),
                ])
                ->defaultSort('published_at', 'desc')
                ->filters([
                    Tables\Filters\SelectFilter::make('category')
                        ->options(BlogPost::CATEGORIES),
                    Tables\Filters\SelectFilter::make('visibility')
                        ->options([
                            'private' => 'Members Only',
                            'public' => 'Public',
                        ]),
                ])
                ->recordUrl(fn (BlogPost $record): string => static::getUrl('view', ['record' => $record]))
                ->actions([
                    Tables\Actions\ViewAction::make()
                        ->label($isEs ? 'Leer Artículo' : 'Read Article')
                        ->icon('heroicon-m-book-open')
                        ->button()
                        ->color('primary'),
                ])
                ->bulkActions([]);
        }

        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('featured_image')
                    ->label('Image')
                    ->square(),
                Tables\Columns\TextColumn::make('title_en')
                    ->label('Title')
                    ->description(fn (BlogPost $record): string => '/blog/'.$record->slug)
                    ->searchable(['title_en', 'title_es', 'slug'])
                    ->sortable(),
                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'recipes' => 'Recipes',
                        'nutrition' => 'Nutrition',
                        'fitness' => 'Fitness',
                        'wellness' => 'Wellness',
                        default => ucfirst((string) $state),
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('visibility')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'public' ? 'success' : 'warning')
                    ->icon(fn (string $state): string => $state === 'public' ? 'heroicon-m-globe-alt' : 'heroicon-m-lock-closed')
                    ->formatStateUsing(fn (string $state): string => $state === 'public' ? 'Public' : 'Members Only')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('Published'),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Published At')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('visibility')
                    ->options([
                        'public' => 'Public',
                        'private' => 'Members Only',
                    ]),
                Tables\Filters\SelectFilter::make('category')
                    ->options(BlogPost::CATEGORIES),
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Published'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Preview'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlogPosts::route('/'),
            'create' => Pages\CreateBlogPost::route('/create'),
            'view' => Pages\ViewBlogPost::route('/{record}'),
            'edit' => Pages\EditBlogPost::route('/{record}/edit'),
        ];
    }
}
