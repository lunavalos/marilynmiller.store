<x-filament-panels::page>
    @php
        $post = $this->record;
        $hasEs = filled($post->title_es) || filled($post->content_es);
        $hasEn = filled($post->title_en) || filled($post->content_en);
        $isEs = $this->lang === 'es';

        $title = $isEs ? ($post->title_es ?: $post->title_en) : $post->title_en;
        $excerpt = $isEs ? ($post->excerpt_es ?: $post->excerpt_en) : $post->excerpt_en;
        $content = $isEs ? ($post->content_es ?: $post->content_en) : ($post->content_en ?: $post->content_es);
        $categoryLabel = match ($post->category) {
            'recipes' => $isEs ? 'Recetas' : 'Recipes',
            'nutrition' => $isEs ? 'Nutrición' : 'Nutrition',
            'fitness' => $isEs ? 'Ejercicio' : 'Fitness & Workouts',
            'wellness' => $isEs ? 'Bienestar' : 'Wellness & Mindset',
            default => ucfirst((string) $post->category),
        };
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <x-filament::section>
            <div class="space-y-6">
                {{-- Top Meta & Language Switcher --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::badge color="primary">
                            {{ $categoryLabel }}
                        </x-filament::badge>

                        <x-filament::badge :color="$post->visibility === 'private' ? 'warning' : 'success'" :icon="$post->visibility === 'private' ? 'heroicon-m-lock-closed' : 'heroicon-m-globe-alt'">
                            {{ $post->visibility === 'private' ? ($isEs ? 'Exclusivo Miembros' : 'Members Only') : ($isEs ? 'Público' : 'Public') }}
                        </x-filament::badge>

                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ ($post->published_at ?? $post->created_at)?->format('M d, Y') }}
                            · {{ $post->estimated_reading_minutes }} {{ $isEs ? 'min de lectura' : 'min read' }}
                        </span>
                    </div>

                    @if($hasEn && $hasEs)
                        <div class="inline-flex rounded-lg border border-gray-200 dark:border-white/10 overflow-hidden text-xs font-semibold">
                            <button
                                type="button"
                                wire:click="$set('lang', 'en')"
                                @class([
                                    'px-3 py-1.5 transition',
                                    'bg-primary-600 text-white' => ! $isEs,
                                    'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300' => $isEs,
                                ])
                            >
                                EN
                            </button>
                            <button
                                type="button"
                                wire:click="$set('lang', 'es')"
                                @class([
                                    'px-3 py-1.5 transition',
                                    'bg-primary-600 text-white' => $isEs,
                                    'bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300' => ! $isEs,
                                ])
                            >
                                ES
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Title & Excerpt --}}
                <div class="space-y-3">
                    <h1 class="text-3xl font-bold tracking-tight text-gray-950 dark:text-white">
                        {{ $title }}
                    </h1>
                    @if($excerpt)
                        <p class="text-base text-gray-600 dark:text-gray-300 leading-relaxed">
                            {{ $excerpt }}
                        </p>
                    @endif
                    @if($post->author)
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $isEs ? 'Por' : 'By' }} <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $post->author->name }}</span>
                        </p>
                    @endif
                </div>

                {{-- Featured Image --}}
                @if($post->featured_image)
                    <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-white/10">
                        <img
                            src="{{ asset('storage/' . $post->featured_image) }}"
                            alt="{{ $title }}"
                            class="w-full max-h-[480px] object-cover"
                        />
                    </div>
                @endif

                {{-- Rich HTML Body --}}
                <div class="prose prose-base dark:prose-invert max-w-none pt-2">
                    {!! $content !!}
                </div>
            </div>
        </x-filament::section>

        <div>
            <x-filament::button
                tag="a"
                href="{{ \App\Filament\Resources\BlogPostResource::getUrl('index') }}"
                color="gray"
                icon="heroicon-m-arrow-left"
            >
                {{ $isEs ? 'Volver a Artículos y Recetas' : 'Back to Articles & Recipes' }}
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
