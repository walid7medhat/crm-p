<?php

namespace App\Console\Commands;

use App\Mail\BirthdayCelebrationMail;
use App\Models\User;
use App\Support\Brand\BrandIsolation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Send the birthday email for one user to a test inbox — no notifications,
 * nothing recorded, the birthday user is not emailed.
 *
 *   php artisan birthdays:test-mail 12 --to=me@example.com
 *   php artisan birthdays:test-mail someone@oiaproperties.com --to=me@example.com
 */
class SendTestBirthdayMail extends Command
{
    protected $signature = 'birthdays:test-mail
        {user : User id or email whose birthday email to render}
        {--to= : Inbox that receives the test email (required)}';

    protected $description = 'Send a test birthday email for a user to your own inbox (no notifications)';

    public function handle(): int
    {
        $to = (string) $this->option('to');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Give a valid test inbox with --to=you@example.com');

            return self::FAILURE;
        }

        $key = (string) $this->argument('user');
        $user = User::withoutGlobalScopes()
            ->when(ctype_digit($key), fn ($q) => $q->whereKey((int) $key), fn ($q) => $q->where('email', $key))
            ->first();

        if (! $user) {
            $this->error("User not found: {$key}");

            return self::FAILURE;
        }

        Mail::to($to)->send(new BirthdayCelebrationMail($user));

        $this->info(sprintf(
            'Sent birthday email for %s (brand: %s) to %s via mailer "%s".',
            $user->name,
            BrandIsolation::brandKeyOfUser($user),
            $to,
            config('mail.default')
        ));

        return self::SUCCESS;
    }
}
