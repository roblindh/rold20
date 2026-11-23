<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Helpers\RolLink;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dynamically bind root URL to incoming request host/scheme (sanitized) to avoid resolving to localhost on remote/mobile devices
        if (!empty($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])) {
            $rawHost = trim($_SERVER['HTTP_HOST']);
            // Allow strict hostnames, IPv4, bracketed IPv6, and optional :port only
            if (preg_match('/^(?:[a-zA-Z0-9.-]+|\[[0-9a-fA-F:]+\])(?::\d{1,5})?$/', $rawHost)) {
                $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
                    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
                    ? 'https://' : 'http://';
                \Illuminate\Support\Facades\URL::forceRootUrl($scheme . $rawHost);
            }
        }

        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.tailwind');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.tailwind');

        // Dynamic cached compendium counts for the sidebar navigation
        View::composer('layouts.partials.sidebar_toc', function ($view) {
            $counts = Cache::remember('sidebar_ref_counts', 3600, function () {
                try {
                    return [
                        'skills'    => (int) DB::table('ref_skills')->count(),
                        'actions'   => (int) DB::table('ref_actions')->count(),
                        'spells'    => (int) DB::table('ref_spells')->count(),
                        'equipment' => (int) DB::table('ref_items')->count(),
                        'creatures' => (int) DB::table('ref_creatures')->count()
                            + (int) DB::table('ref_templates')->where('ID', '!=', 33)->count(),
                        'cultures'  => (int) DB::table('ref_cultures')->count(),
                        'other'     => (int) DB::table('ref_stagedconditions')->count()
                            + (int) DB::table('ref_organizations')->count(),
                    ];
                } catch (\Throwable $e) {
                    return [];
                }
            });
            $view->with('sidebarRefCounts', $counts);
        });

        // Register custom Blade directives for rules auto-linking & tooltips
        Blade::directive('ruleLink', function ($expression) {
            return "<?php echo \App\Helpers\RolLink::rule($expression); ?>";
        });

        Blade::directive('refLink', function ($expression) {
            return "<?php echo \App\Helpers\RolLink::reference($expression); ?>";
        });

        Blade::directive('traits', function ($expression) {
            return "<?php echo \App\Helpers\RolLink::parseTraits($expression); ?>";
        });

        Blade::directive('natAttacks', function ($expression) {
            return "<?php echo \App\Helpers\RolLink::parseNaturalAttacks($expression); ?>";
        });
    }
}
