<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Api\SubscriberController;
use App\Models\BeforeAfter;
use App\Models\Plan;
use App\Models\WebsiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/simulate-payment/{user}', [AuthController::class, 'simulatePayment']);
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook']);

Route::get('/blog', [BlogController::class, 'index']);
Route::get('/blog/{slug}', [BlogController::class, 'show']);
Route::get('/plans/{slug}', [PlanController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user()->load('plan'));
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('subscriber')->group(function () {
        Route::get('/dashboard', [SubscriberController::class, 'dashboard']);
        Route::get('/courses', [SubscriberController::class, 'courses']);
        Route::get('/courses/{id}', [SubscriberController::class, 'course']);
        Route::get('/videos', [SubscriberController::class, 'videos']);
        Route::get('/videos/{id}', [SubscriberController::class, 'video']);
        Route::get('/live-events', [SubscriberController::class, 'liveEvents']);
        Route::get('/sessions', [SubscriberController::class, 'sessions']);
        Route::post('/sessions/{sessionId}/book', [SubscriberController::class, 'bookSession']);
        Route::get('/bookings', [SubscriberController::class, 'myBookings']);
        Route::get('/blog', [BlogController::class, 'subscriberIndex']);
        Route::get('/blog/{slug}', [BlogController::class, 'subscriberShow']);
        Route::get('/profile', [SubscriberController::class, 'profile']);
        Route::patch('/profile', [SubscriberController::class, 'updateProfile']);
    });
});

Route::get('/content', function () {
    $content = WebsiteContent::first();
    $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
    $beforeAfters = BeforeAfter::where('is_active', true)
        ->orderBy('sort_order')
        ->orderByDesc('created_at')
        ->get()
        ->map(fn (BeforeAfter $item): array => [
            'id' => $item->id,
            'title_en' => $item->title_en,
            'title_es' => $item->title_es,
            'description_en' => $item->description_en,
            'description_es' => $item->description_es,
            'before_image' => asset('storage/'.$item->before_image),
            'after_image' => asset('storage/'.$item->after_image),
        ])
        ->values();

    if (! $content) {
        return response()->json([
            'gallery' => [],
            'plans' => $plans,
            'testimonials' => [],
            'faqs' => [],
            'stats' => [],
            'hero' => null,
            'about' => null,
            'before_afters' => $beforeAfters,
        ]);
    }

    // Process image paths for full URLs
    $data = $content->toArray();
    $data['plans'] = $plans;
    $data['before_afters'] = $beforeAfters;

    if (! empty($data['gallery'])) {
        $data['gallery'] = array_map(fn ($path) => asset("storage/$path"), $data['gallery']);
    }

    if (! empty($data['testimonials'])) {
        foreach ($data['testimonials'] as &$testimonial) {
            if (! empty($testimonial['image'])) {
                $testimonial['image'] = asset('storage/'.$testimonial['image']);
            }
        }
    }

    if (! empty($data['hero']['image'])) {
        $data['hero']['image'] = asset('storage/'.$data['hero']['image']);
    }

    if (! empty($data['about']['image'])) {
        $data['about']['image'] = asset('storage/'.$data['about']['image']);
    }

    return response()->json($data);
});
