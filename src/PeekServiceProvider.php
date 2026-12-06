<?php
namespace Peek;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class PeekServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (!env('PEEK_ENABLED', config('app.debug'))) return;

        // PEEK_QUERIES=true in .env -> show every SQL query
        if (env('PEEK_QUERIES', false)) {
            DB::listen(fn ($q) => Peek::send('query', [
                'sql' => $q->sql, 'bindings' => $q->bindings, 'ms' => round($q->time, 2),
            ]));
        }

        // PEEK_EXCEPTIONS=true -> show reported exceptions
        if (env('PEEK_EXCEPTIONS', false)) {
            $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class)
                ->reportable(fn (\Throwable $e) => Peek::send('exception', $e));
        }
    }
}
