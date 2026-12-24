<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\User;
use App\Repairs\DefaultStatuses;
use App\Support\DemoLogin;
use App\Support\DemoShop;
use App\Support\Settings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('app:install {--no-demo : Skip the demo content} {--no-admin : Do not create an owner account}')]
#[Description('Prepare the database, load the demo shop and create the first owner')]
class AppInstall extends Command
{
    private ?string $trialPassword = null;

    public function handle(Settings $settings, DefaultStatuses $statuses, DemoShop $demo): int
    {
        $this->trialPassword = null;

        // Only when there is none: a new key would make stored lock codes unreadable.
        if (! config('app.key')) {
            $this->call('key:generate', ['--force' => true]);
        }

        $database = config('database.connections.sqlite.database');

        if (config('database.default') === 'sqlite' && $database !== ':memory:' && ! is_file($database)) {
            touch($database);
        }

        $this->call('migrate', ['--force' => true]);

        if (! is_link(public_path('storage'))) {
            $this->call('storage:link');
        }

        $statuses();

        if (! $this->option('no-demo')) {
            if ($settings->all() !== [] || Customer::query()->exists()) {
                $this->components->warn('This shop already has content, demo content was not loaded.');
            } else {
                $demo->load();
                $this->components->info('Demo content loaded.');
            }
        }

        if (! $this->option('no-admin') && User::query()->active()->where('role', User::OWNER)->doesntExist()) {
            $this->createOwner();
        }

        $this->summary();

        return self::SUCCESS;
    }

    /** Last on the screen after "composer setup": where to go and, once, the trial password. */
    private function summary(): void
    {
        $this->components->info('Ready.');

        if ($this->laravel->isLocal()) {
            $port = parse_url((string) config('app.url'), PHP_URL_PORT) ?: 8102;
            $this->line("  Start:     php artisan serve --port={$port}");
        }

        $this->line('  Panel:     '.route('admin.login'));

        if ($this->trialPassword !== null) {
            $this->line('  User:      '.DemoLogin::NAME);
            $this->line("  Password:  {$this->trialPassword}");
            $this->newLine();
            $this->line('  This password is shown only now and works only on this computer.');
            $this->line('  Forgot it? Run: php artisan app:admin');
        }

        $this->newLine();
    }

    private function createOwner(): void
    {
        $email = config('shop.admin.email');
        $secret = config('shop.admin.password');

        if ($email && $secret) {
            if (strlen($secret) < 10) {
                $this->components->warn('ADMIN_PASSWORD needs at least 10 characters. No owner created. Run: php artisan app:admin');

                return;
            }

            User::createAs(User::OWNER, 'Admin', $email, $secret);
            $this->components->info("Owner created: {$email}");
        } elseif (DemoLogin::allowedByConfig()) {
            $this->trialPassword = Str::password(16, symbols: false);
            User::createAs(User::OWNER, 'Admin', DemoLogin::NAME, $this->trialPassword);
        } elseif ($this->input->isInteractive()) {
            $this->call('app:admin');
        } else {
            $this->components->warn('No owner created. Run: php artisan app:admin');
        }
    }
}
