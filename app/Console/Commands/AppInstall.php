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

#[Signature('app:install {--no-demo : Skip the demo content} {--no-admin : Do not create an owner account}')]
#[Description('Prepare the database, load the demo shop and create the first owner')]
class AppInstall extends Command
{
    public function handle(Settings $settings, DefaultStatuses $statuses, DemoShop $demo): int
    {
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

        $this->components->info('Ready. Panel: '.route('admin.login'));

        return self::SUCCESS;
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
            User::createAs(User::OWNER, 'Admin', DemoLogin::NAME, DemoLogin::NAME);
            $this->components->warn('Trial login: admin / admin. It works only on this computer. Set your own under Account, or run: php artisan app:admin');
        } elseif ($this->input->isInteractive()) {
            $this->call('app:admin');
        } else {
            $this->components->warn('No owner created. Run: php artisan app:admin');
        }
    }
}
