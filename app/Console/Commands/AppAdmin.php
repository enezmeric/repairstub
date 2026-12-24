<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\DemoLogin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:admin')]
#[Description('Create an owner, or set a new password for an account (asks before making a technician an owner)')]
class AppAdmin extends Command
{
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->components->error('Run this command in a terminal, it asks for a password.');

            return self::FAILURE;
        }

        $email = text('Owner email', required: true, validate: ['email' => 'email']);
        $user = User::query()->firstWhere('email', $email);

        if ($user && ! $user->isOwner() && ! confirm("{$email} is a technician. Make this account an owner?", default: false)) {
            $this->components->warn('Nothing was changed.');

            return self::FAILURE;
        }

        $secret = password('Password (at least 10 characters)', required: true, validate: ['password' => 'min:10']);

        if ($user) {
            $user->password = $secret;
            $user->role = User::OWNER;
            $user->active = true;
            $user->endSessions();
        } else {
            User::createAs(User::OWNER, 'Admin', $email, $secret);
        }

        // The trial login has done its job.
        User::query()->where('email', DemoLogin::NAME)->first()?->delete();
        $this->components->info("Ready: {$email}");

        return self::SUCCESS;
    }
}
