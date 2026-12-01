<x-filament-widgets::widget>
    @if(! $user->is_active)
        @php
            $isEs = ($user->preferred_language ?? 'en') === 'es';
        @endphp
        <div class="py-6">
            <div class="max-w-5xl mx-auto space-y-8">
                <div class="text-center space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-primary-500/10 text-primary-600 dark:text-primary-400">
                        {{ $isEs ? 'Únete a MillyFit' : 'Join MillyFit' }}
                    </span>
                    <h2 class="text-3xl font-bold tracking-tight text-gray-950 dark:text-white">
                        {{ $isEs ? 'Elige tu plan para activar tu cuenta' : 'Choose your plan to activate your account' }}
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-xl mx-auto">
                        {{ $isEs
                            ? 'Selecciona tu membresía y completa tu pago seguro en Stripe para desbloquear todos tus cursos, videos y sesiones en vivo.'
                            : 'Select your membership and complete your secure payment via Stripe to unlock all your courses, on-demand videos, and live sessions.' }}
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
                    @foreach($availablePlans as $planItem)
                        @php
                            $isSelected = $user->plan_id === $planItem->id;
                            $isFeatured = (bool) $planItem->is_featured;
                            $planName = $isEs ? ($planItem->name_es ?: $planItem->name_en) : $planItem->name_en;
                            $planDesc = $isEs ? ($planItem->description_es ?: $planItem->description_en) : $planItem->description_en;
                            $cycleLabel = match ($planItem->billing_cycle) {
                                'every_4_weeks' => $isEs ? 'cada 4 semanas' : 'every 4 weeks',
                                'one_time' => $isEs ? 'pago único' : 'one-time',
                                default => $planItem->billing_cycle,
                            };
                        @endphp

                        <div @class([
                            'relative flex flex-col justify-between rounded-2xl p-6 transition shadow-sm',
                            'border-2 border-primary-500 bg-primary-50/30 dark:bg-primary-950/20 shadow-md' => $isFeatured || $isSelected,
                            'border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900' => ! $isFeatured && ! $isSelected,
                        ])>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-xl font-bold text-gray-950 dark:text-white">
                                        {{ $planName }}
                                    </h3>
                                    @if($isSelected)
                                        <x-filament::badge color="warning" size="sm">
                                            {{ $isEs ? 'Tu selección' : 'Selected' }}
                                        </x-filament::badge>
                                    @elseif($isFeatured)
                                        <x-filament::badge color="primary" size="sm">
                                            {{ $isEs ? 'Más Popular' : 'Most Popular' }}
                                        </x-filament::badge>
                                    @endif
                                </div>

                                @if($planDesc)
                                    <p class="text-sm text-gray-600 dark:text-gray-300">
                                        {{ $planDesc }}
                                    </p>
                                @endif

                                <div class="pt-2 pb-4 border-b border-gray-200/70 dark:border-white/10">
                                    <span class="text-3xl font-extrabold text-gray-950 dark:text-white">
                                        ${{ number_format($planItem->price, 2) }}
                                    </span>
                                    <span class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">
                                        USD @if($cycleLabel) · {{ $cycleLabel }} @endif
                                    </span>
                                </div>

                                @if(! empty($planItem->features))
                                    <ul class="space-y-2.5 pt-2">
                                        @foreach($planItem->features as $feat)
                                            <li class="flex items-start gap-2.5 text-sm text-gray-700 dark:text-gray-300">
                                                <x-filament::icon icon="heroicon-m-check-circle" class="h-5 w-5 text-primary-600 dark:text-primary-400 shrink-0 mt-0.5" />
                                                <span>{{ $isEs ? ($feat['feature_es'] ?? $feat['feature_en'] ?? '') : ($feat['feature_en'] ?? '') }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            <div class="pt-6 mt-6">
                                <x-filament::button
                                    wire:click="selectAndPayPlan({{ $planItem->id }})"
                                    color="primary"
                                    size="lg"
                                    icon="heroicon-m-credit-card"
                                    class="w-full justify-center"
                                >
                                    {{ $isEs ? 'Continuar al Pago' : 'Proceed to Checkout' }}
                                </x-filament::button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @else
    <div class="space-y-8">
        {{-- Welcome & Plan Banner --}}
        <x-filament::section>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
                        Welcome back, {{ $user->name }}! ✨
                    </h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        @if($plan)
                            You are subscribed to the <span class="font-semibold text-primary-600 dark:text-primary-400">{{ $plan->name_en }}</span> plan. Here is everything included in your membership.
                        @else
                            Explore your member dashboard and available training programs below.
                        @endif
                    </p>

                    @if($plan && !empty($plan->features))
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach($plan->features as $feat)
                                <x-filament::badge color="primary" icon="heroicon-m-check-circle">
                                    {{ $feat['feature_en'] ?? '' }}
                                </x-filament::badge>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-filament::button tag="a" href="{{ \Jeffgreco13\FilamentBreezy\Pages\MyProfilePage::getUrl() }}" color="gray" icon="heroicon-m-credit-card">
                        My Plan & Profile
                    </x-filament::button>
                    @if(\App\Filament\Resources\CourseResource::canViewAny())
                        <x-filament::button tag="a" href="{{ \App\Filament\Resources\CourseResource::getUrl('index') }}" icon="heroicon-m-academic-cap">
                            Browse Courses
                        </x-filament::button>
                    @endif
                    @if(\App\Filament\Resources\LiveEventResource::canViewAny())
                        <x-filament::button tag="a" href="{{ \App\Filament\Resources\LiveEventResource::getUrl('index') }}" color="gray" icon="heroicon-m-video-camera">
                            Live Events
                        </x-filament::button>
                    @endif
                    @if(\App\Filament\Resources\BlogPostResource::canViewAny())
                        <x-filament::button tag="a" href="{{ \App\Filament\Resources\BlogPostResource::getUrl('index') }}" color="gray" icon="heroicon-m-newspaper">
                            Blog & Recipes
                        </x-filament::button>
                    @endif
                </div>
            </div>
        </x-filament::section>

        {{-- My Courses --}}
        @if(\App\Filament\Resources\CourseResource::canViewAny())
            <x-filament::section heading="My Courses" description="Structured training programs included in your plan" icon="heroicon-o-academic-cap">
                @if($courses->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400 py-4">No courses are currently published for your plan yet.</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($courses as $course)
                            <div class="flex flex-col rounded-xl border border-gray-200 dark:border-white/10 overflow-hidden bg-white dark:bg-gray-900 shadow-sm">
                                @if($course->thumbnail_url)
                                    <img src="{{ asset('storage/' . $course->thumbnail_url) }}" alt="{{ $course->title_en }}" class="h-44 w-full object-cover" />
                                @else
                                    <div class="h-44 w-full bg-primary-500/10 flex items-center justify-center">
                                        <x-filament::icon icon="heroicon-o-academic-cap" class="h-12 w-12 text-primary-500" />
                                    </div>
                                @endif
                                <div class="p-4 flex-1 flex flex-col justify-between space-y-4">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <x-filament::badge color="primary" size="sm">
                                                {{ $course->modules_count }} {{ \Illuminate\Support\Str::plural('Module', $course->modules_count) }}
                                            </x-filament::badge>
                                        </div>
                                        <h3 class="font-bold text-base text-gray-950 dark:text-white">{{ $course->title_en }}</h3>
                                        @if($course->description_en)
                                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">{{ $course->description_en }}</p>
                                        @endif
                                    </div>
                                    <div class="pt-2">
                                        <x-filament::button tag="a" href="{{ \App\Filament\Resources\CourseResource::getUrl('view', ['record' => $course]) }}" size="sm" icon="heroicon-m-play-circle" class="w-full">
                                            Start / Watch Course
                                        </x-filament::button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        @endif

        {{-- Upcoming Live Events & Agenda Sessions --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @if(\App\Filament\Resources\LiveEventResource::canViewAny())
                <x-filament::section heading="Live Events" description="Join interactive live coaching & classes" icon="heroicon-o-video-camera">
                    @if($liveEvents->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400 py-4">No upcoming live events scheduled right now.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($liveEvents as $event)
                                <div class="flex items-center justify-between gap-4 p-3 rounded-lg border border-gray-200 dark:border-white/10">
                                    <div>
                                        <h4 class="font-semibold text-sm text-gray-950 dark:text-white">{{ $event->title_en }}</h4>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            {{ $event->start_time?->format('M d, Y · g:i A') }}
                                        </p>
                                    </div>
                                    @if($event->meeting_url)
                                        <x-filament::button tag="a" href="{{ $event->meeting_url }}" target="_blank" size="xs" color="success" icon="heroicon-m-arrow-top-right-on-square">
                                            Join Live
                                        </x-filament::button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            @endif

            @if(\App\Filament\Resources\VideoResource::canViewAny() || $videos->isNotEmpty())
                <x-filament::section heading="On-Demand Videos" description="Workout videos included in your membership" icon="heroicon-o-play-circle">
                    @if($videos->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400 py-4">No on-demand videos published for your plan yet.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($videos as $video)
                                <div class="flex items-center justify-between gap-4 p-3 rounded-lg border border-gray-200 dark:border-white/10">
                                    <div>
                                        <h4 class="font-semibold text-sm text-gray-950 dark:text-white">{{ $video->title_en }}</h4>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            {{ $video->duration_minutes ? $video->duration_minutes . ' mins' : 'On-demand video' }}
                                        </p>
                                    </div>
                                    <x-filament::button tag="a" href="{{ \App\Filament\Resources\VideoResource::getUrl('view', ['record' => $video]) }}" size="xs" icon="heroicon-m-play">
                                        Watch
                                    </x-filament::button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            @endif
        </div>

        {{-- Latest Articles & Recipes --}}
        @if(\App\Filament\Resources\BlogPostResource::canViewAny())
            @php
                $isEs = ($user->preferred_language ?? 'en') === 'es';
            @endphp
            <x-filament::section
                :heading="$isEs ? 'Artículos y Recetas' : 'Articles & Recipes'"
                :description="$isEs ? 'Recetas saludables, guías de nutrición y consejos de entrenamiento de Marilyn' : 'Healthy recipes, nutrition guides, and workout tips from Marilyn'"
                icon="heroicon-o-newspaper"
            >
                @if($blogPosts->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400 py-4">
                        {{ $isEs ? 'Aún no hay artículos publicados.' : 'No articles or recipes have been published yet.' }}
                    </p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($blogPosts as $post)
                            @php
                                $postTitle = $isEs ? ($post->title_es ?: $post->title_en) : $post->title_en;
                                $postExcerpt = $isEs ? ($post->excerpt_es ?: $post->excerpt_en) : $post->excerpt_en;
                                $catLabel = match ($post->category) {
                                    'recipes' => $isEs ? 'Recetas' : 'Recipes',
                                    'nutrition' => $isEs ? 'Nutrición' : 'Nutrition',
                                    'fitness' => $isEs ? 'Ejercicio' : 'Fitness',
                                    'wellness' => $isEs ? 'Bienestar' : 'Wellness',
                                    default => ucfirst((string) $post->category),
                                };
                            @endphp
                            <div class="flex flex-col rounded-xl border border-gray-200 dark:border-white/10 overflow-hidden bg-white dark:bg-gray-900 shadow-sm">
                                @if($post->featured_image)
                                    <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $postTitle }}" class="h-44 w-full object-cover" />
                                @else
                                    <div class="h-44 w-full bg-primary-500/10 flex items-center justify-center">
                                        <x-filament::icon icon="heroicon-o-newspaper" class="h-12 w-12 text-primary-500" />
                                    </div>
                                @endif
                                <div class="p-4 flex-1 flex flex-col justify-between space-y-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <x-filament::badge color="primary" size="sm">
                                                {{ $catLabel }}
                                            </x-filament::badge>
                                            @if($post->visibility === 'private')
                                                <x-filament::badge color="warning" size="sm" icon="heroicon-m-lock-closed">
                                                    {{ $isEs ? 'Exclusivo Miembros' : 'Members Only' }}
                                                </x-filament::badge>
                                            @endif
                                        </div>
                                        <h3 class="font-bold text-base text-gray-950 dark:text-white">{{ $postTitle }}</h3>
                                        @if($postExcerpt)
                                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">{{ $postExcerpt }}</p>
                                        @endif
                                    </div>
                                    <div class="pt-2">
                                        <x-filament::button tag="a" href="{{ \App\Filament\Resources\BlogPostResource::getUrl('view', ['record' => $post]) }}" size="sm" icon="heroicon-m-book-open" class="w-full">
                                            {{ $isEs ? 'Leer Artículo' : 'Read Article' }}
                                        </x-filament::button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
    @endif
</x-filament-widgets::widget>
