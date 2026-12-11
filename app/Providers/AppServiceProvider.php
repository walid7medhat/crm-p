<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\Events\MessageFailed;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadComment;
use App\Models\LeadHistory;
use App\Models\Listing;
use App\Observers\ActivityObserver;
use App\Observers\LeadMatchObserver;
use App\Observers\ListingMatchObserver;
use App\Observers\DealAssignmentLearningObserver;
use App\Observers\LeadFirstContactObserver;
use App\Observers\LiveWatchActivityObserver;
use App\Observers\LiveWatchLeadHistoryObserver;
use App\Observers\OwnerPulseHistoryObserver;
use App\Observers\SalesIntelligenceDealObserver;
use App\Observers\SalesIntelligenceLeadActivityObserver;
use App\Observers\AiSalesIntelligence\AiSalesIntelligenceDealObserver;
use App\Observers\AiSalesIntelligence\AiSalesIntelligenceLeadActivityObserver;
use App\Observers\AiSalesIntelligence\AiSalesIntelligenceLeadCommentObserver;
use App\Observers\AiSalesIntelligence\AiSalesIntelligenceLeadObserver;
use App\Observers\LeadCommentObserver;
use App\Observers\LeadObserver;
use Spatie\Activitylog\Models\Activity;
use App\Support\Brand\BrandContext;
use App\Support\Brand\BrandResolver;
use App\Support\InfrastructureBootstrap;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        InfrastructureBootstrap::boot($this->app);

        $this->app->singleton(BrandContext::class);
        $this->app->singleton(BrandResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // tymon/jwt-auth registers jwt.auth → Tymon\Authenticate during package boot and
        // overwrites bootstrap/app.php aliases. Re-assert after boot so our wrapper runs:
        // Tymon auth (unchanged OIA) → Luxvant-only brand allowlist.
        $this->app->booted(function () {
            $router = $this->app['router'];
            $router->aliasMiddleware('jwt.auth', \App\Http\Middleware\JwtAuthMiddleware::class);
            $router->aliasMiddleware('brand.access', \App\Http\Middleware\EnsureBrandAccess::class);
            $router->aliasMiddleware('brand.resolve', \App\Http\Middleware\ResolveBrandFromHost::class);
            $router->aliasMiddleware(
                'brand.block_luxvant_public',
                \App\Http\Middleware\BlockRiskyPublicOnLuxvant::class
            );
        });

        // Settings → Account Emails "send" endpoint. Own key: plain `throttle:N,1` shares one
        // per-user counter with other throttled routes (e.g. location pings every few seconds).
        \Illuminate\Support\Facades\RateLimiter::for('account-emails', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)
                ->by('account-emails:' . ($request->user()?->id ?? $request->ip()));
        });

        // Isolated from other throttle:30,1 routes. Client cool-down is ~45–180s; 20/min
        // still allows reconnect bursts without raising the global API throttle.
        \Illuminate\Support\Facades\RateLimiter::for('location-tracking', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(20)
                ->by('location-tracking:' . ($request->user()?->id ?? $request->ip()));
        });

        // Live Watch: heartbeat ~30s; allow reconnect bursts without sharing other throttle buckets.
        \Illuminate\Support\Facades\RateLimiter::for('live-watch-heartbeat', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(30)
                ->by('live-watch-hb:' . ($request->user()?->id ?? $request->ip()));
        });
        // Sidebar badges are pushed (SidebarCountsChanged) instead of polled every minute.
        \App\Support\SidebarCounts::registerModelHooks();

        // Lead board is the heaviest endpoint. People load it a few times a minute at most;
        // this only stops scripts/integrations from looping it (user 33 hit ~14/min, 24h a day).
        \Illuminate\Support\Facades\RateLimiter::for('kanban-board', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute((int) config('lead_scoring.kanban_board_per_minute', 30))
                ->by('kanban-board:' . ($request->user()?->id ?? $request->ip()));
        });
        \Illuminate\Support\Facades\RateLimiter::for('live-watch-navigation', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)
                ->by('live-watch-nav:' . ($request->user()?->id ?? $request->ip()));
        });

        // Auth login: IP + normalized email buckets (casing/format resistant). Soft limits avoid lockouts.
        \Illuminate\Support\Facades\RateLimiter::for('auth-login', function (\Illuminate\Http\Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(20)->by('auth-login-ip:'.$request->ip()),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(8)->by('auth-login-email:'.$request->ip().'|'.$email),
            ];
        });

        // OSINT Search: a few Sherlock runs per super admin. Polling uses its own bucket.
        \Illuminate\Support\Facades\RateLimiter::for('osint-search', function (\Illuminate\Http\Request $request) {
            $id = $request->user()?->id ?? $request->ip();

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 5)->by('osint-search:'.$id),
                \Illuminate\Cache\RateLimiting\Limit::perDay(20)->by('osint-search-day:'.$id),
            ];
        });
        \Illuminate\Support\Facades\RateLimiter::for('osint-poll', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(120)
                ->by('osint-poll:'.($request->user()?->id ?? $request->ip()));
        });

        \Illuminate\Support\Facades\RateLimiter::for('ai-intelligence-start', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perHour(20)
                ->by('ai-intelligence-start:'.($request->user()?->id ?? $request->ip()));
        });
        \Illuminate\Support\Facades\RateLimiter::for('ai-intelligence-poll', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(120)
                ->by('ai-intelligence-poll:'.($request->user()?->id ?? $request->ip()));
        });
        \Illuminate\Support\Facades\RateLimiter::for('ai-ask', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perHour(40)
                ->by('ai-ask:'.($request->user()?->id ?? $request->ip()));
        });

        // Forgot-password: stricter — email sending cost + enumeration resistance.
        \Illuminate\Support\Facades\RateLimiter::for('auth-forgot-password', function (\Illuminate\Http\Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by('auth-forgot-ip:'.$request->ip()),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('auth-forgot-email:'.$request->ip().'|'.$email),
            ];
        });

    //       Event::listen(MessageSending::class, function ($event) {
    //     \Log::info('📤 Sending Email', [
    //         'to' => $event->message->getTo(),
    //         'subject' => $event->message->getSubject(),
    //     ]);
    // });
\Illuminate\Support\Facades\Response::macro('secureHeaders', function ($response) {
        return $response->header('Permissions-Policy', 'geolocation=(self)');
    });
    Event::listen(MessageFailed::class, function ($event) {
        \Log::error('❌ Mail Failed', [
            'to' => $event->message->getTo(),
            'subject' => $event->message->getSubject(),
            'error' => $event->exception->getMessage(),
        ]);
    });
        // Sender name per company: Luxvant recipients see "Luxvant Properties".
        Event::listen(MessageSending::class, function (MessageSending $event) {
            try {
                \App\Support\Brand\BrandMailFrom::apply($event->message);
            } catch (\Throwable $e) {
                \Log::warning('Brand mail sender not applied: '.$e->getMessage());
            }
        });

        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            // Luxvant users get a Luxvant link, OIA users an OIA link.
            $base = \App\Support\Brand\BrandUrl::forUser($notifiable);
            $email = urlencode($notifiable->getEmailForPasswordReset());

            return $base.'/reset-password?token='.urlencode($token).'&email='.$email;
        });

        // Every emailed notification: url(...) inside toMail() points at the recipient's
        // company site (Luxvant / OIA), also when sent from a queue or scheduled job.
        Event::listen(\Illuminate\Notifications\Events\NotificationSending::class, function ($event) {
            if ($event->channel === 'mail' && $event->notifiable instanceof \App\Models\User) {
                \Illuminate\Support\Facades\URL::forceRootUrl(\App\Support\Brand\BrandUrl::forUser($event->notifiable));

                // Header + "Regards," in the email layout use APP_NAME: show the recipient's company.
                $company = \App\Support\Brand\BrandMailFrom::companyName(
                    \App\Support\Brand\BrandUrl::brandKeyFor($event->notifiable)
                );
                if ($company) {
                    $this->app->instance('brand.mail.original_app_name', config('app.name'));
                    config(['app.name' => $company]);
                }
            }
        });
        $resetRoot = function ($event) {
            if ($event->channel === 'mail') {
                \Illuminate\Support\Facades\URL::forceRootUrl(null);
                if ($this->app->bound('brand.mail.original_app_name')) {
                    config(['app.name' => $this->app->make('brand.mail.original_app_name')]);
                    $this->app->forgetInstance('brand.mail.original_app_name');
                    unset($this->app['brand.mail.original_app_name']);
                }
            }
        };
        Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, $resetRoot);
        Event::listen(\Illuminate\Notifications\Events\NotificationFailed::class, $resetRoot);

        Deal::observe(SalesIntelligenceDealObserver::class);
        Deal::observe(AiSalesIntelligenceDealObserver::class);
        Deal::observe(DealAssignmentLearningObserver::class);
        Lead::observe(AiSalesIntelligenceLeadObserver::class);
        LeadActivity::observe(SalesIntelligenceLeadActivityObserver::class);
        LeadActivity::observe(AiSalesIntelligenceLeadActivityObserver::class);
        LeadActivity::observe(LeadFirstContactObserver::class);
        LeadComment::observe(AiSalesIntelligenceLeadCommentObserver::class);

            Lead::observe(LeadObserver::class);
            LeadComment::observe(LeadCommentObserver::class);
            LeadActivity::observe(ActivityObserver::class);

        // Match Studio: re-match leads and listings when they change.
        Lead::observe(LeadMatchObserver::class);
        Listing::observe(ListingMatchObserver::class);

        // Super Admin Live Watch: mirror existing history/activity into the timeline.
        LeadHistory::observe(LiveWatchLeadHistoryObserver::class);
        LeadHistory::observe(OwnerPulseHistoryObserver::class);
        Activity::observe(LiveWatchActivityObserver::class);
    }
}
