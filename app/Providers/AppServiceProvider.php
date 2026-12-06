<?php

namespace App\Providers;

use App\Contracts\SshClient;
use App\Services\PhpseclibSshClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SshClient::class, fn (): PhpseclibSshClient => new PhpseclibSshClient(
            host: (string) config('site-checker.ssh.host'),
            port: (int) config('site-checker.ssh.port', 22),
            user: (string) config('site-checker.ssh.user'),
            privateKeyPath: (string) config('site-checker.ssh.private_key_path'),
            timeout: (int) config('site-checker.ssh.timeout', 30),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
