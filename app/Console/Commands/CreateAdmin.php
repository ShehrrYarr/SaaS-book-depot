<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Adds a Super Admin, or sets a new password for one who exists (for
 * example when the only one forgot theirs). Asks for the password so it
 * never ends up in the shell's history.
 */
class CreateAdmin extends Command
{
    protected $signature = 'bookdepot:create-admin {--email= : Their email address} {--name= : Their name}';

    protected $description = 'Add a Super Admin, or set a new password for an existing one';

    public function handle(): int
    {
        $email = Str::lower(trim((string) ($this->option('email') ?: text(
            label: 'Email',
            placeholder: 'you@example.com',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
        ))));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That isn’t a valid email address.');

            return self::FAILURE;
        }

        $admin = Admin::query()->where('email', $email)->first();

        if ($admin && ! confirm("{$admin->name} is already a Super Admin. Set a new password for them?", default: false)) {
            return self::SUCCESS;
        }

        $name = $admin?->name ?? trim((string) ($this->option('name') ?: text(label: 'Name', default: 'Platform Admin', required: true)));

        $password = password(
            label: 'Password',
            hint: 'At least 12 characters.',
            required: true,
            validate: fn (string $value) => Str::length($value) < 12 ? 'Use at least 12 characters.' : null,
        );

        if (password(label: 'Type it again', required: true) !== $password) {
            $this->error('The passwords didn’t match. Nothing was changed.');

            return self::FAILURE;
        }

        if ($admin) {
            // A new remember token signs them out of "keep me signed in" browsers.
            $admin->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            Audit::record('admin.password_reset', "Set a new password for Super Admin {$admin->name} from the command line", $admin);
            $this->info("New password set for {$admin->email}.");
        } else {
            $admin = Admin::query()->create(['name' => $name, 'email' => $email, 'password' => $password]);
            Audit::record('admin.created', "Added Super Admin {$admin->name} ({$admin->email}) from the command line", $admin);
            $this->info("{$admin->name} can now sign in at ".url('/admin/login').'.');
        }

        return self::SUCCESS;
    }
}
