<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Temporary SMTP connectivity verifier.
 *
 * Sends a plain text test email through the currently configured Laravel
 * mailer (intended for Brevo SMTP verification in local/staging).
 * Remove when no longer needed.
 */
Artisan::command('mail:test {email : Recipient email address}', function () {
    $to = (string) $this->argument('email');

    if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $this->error('Invalid email format.');
        return 1;
    }

    try {
        Mail::raw(
            "UNOclinic SMTP test successful.\n\nSent at: " . now()->toDateTimeString(),
            function ($message) use ($to) {
                $message->to($to)
                    ->subject('UNOclinic SMTP Test');
            }
        );

        $this->info("SMTP test mail dispatched to {$to}.");
        return 0;
    } catch (\Throwable $e) {
        $this->error('SMTP test failed: ' . $e->getMessage());
        return 1;
    }
})->purpose('Temporary SMTP test email command');

/**
 * Cleanup helper for demo/test users created during smoke checks.
 *
 * Default behavior is non-destructive: mark matching accounts as
 * suspended so they disappear from active workflows but remain auditable.
 *
 * Use --delete to permanently remove those users.
 *
 * Matching rules:
 * - name starts with "Smoke " or "Inv "
 * - email contains "smoke" OR starts with "inv."
 */
Artisan::command('users:cleanup-demo {--delete : Permanently delete matched demo users}', function () {
    $query = User::query()->where(function ($q) {
        $q->where('name', 'like', 'Smoke %')
          ->orWhere('name', 'like', 'Inv %')
          ->orWhere('email', 'like', '%smoke%')
          ->orWhere('email', 'like', 'inv.%');
    });

    $users = $query->get(['id', 'name', 'email', 'status']);
    if ($users->isEmpty()) {
        $this->info('No demo users matched the cleanup filter.');
        return;
    }

    $this->line('Matched demo users:');
    $this->table(['ID', 'Name', 'Email', 'Status'], $users->map(fn ($u) => [
        $u->id, $u->name, $u->email, $u->status,
    ]));

    if ($this->option('delete')) {
        User::query()->whereIn('id', $users->pluck('id'))->delete();
        $this->warn('Deleted ' . $users->count() . ' demo user(s).');
        return;
    }

    User::query()
        ->whereIn('id', $users->pluck('id'))
        ->update(['status' => User::STATUS_SUSPENDED]);

    $this->info('Suspended ' . $users->count() . ' demo user(s).');
})->purpose('Suspend or delete demo/smoke users');
