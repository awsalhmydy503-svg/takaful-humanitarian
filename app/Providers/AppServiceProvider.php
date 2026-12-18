<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
  public function boot(): void {
    date_default_timezone_set(config('app.timezone'));
    if (app()->environment('production') && str_starts_with((string)config('app.url'),'https://')) {
      \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
      \Illuminate\Support\Facades\URL::forceScheme('https');
    }
  }
}
