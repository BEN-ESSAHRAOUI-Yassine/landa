<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateOwnerCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:create-owner
                            {--name= : The owner display name}
                            {--email= : The owner email address}
                            {--password= : The owner password (prompted when omitted)}
                            {--force : Update the existing owner account instead of failing}';

    /**
     * @var string
     */
    protected $description = 'Create or update the single owner account (public registration is disabled)';

    public function handle(): int
    {
        $existing = User::query()->orderBy('id')->first();

        if ($existing !== null && ! $this->option('force')) {
            $this->components->error("An owner account already exists ({$existing->email}). Use --force to update it.");

            return self::FAILURE;
        }

        $name = $this->option('name') ?: config('property.owner.name') ?: $existing?->name;
        $email = $this->option('email') ?: config('property.owner.email') ?: $existing?->email;

        if (! is_string($name) || trim($name) === '') {
            $name = $this->ask('Owner name', 'Propriétaire');
        }

        if (! is_string($email) || trim($email) === '') {
            $email = $this->ask('Owner email address');
        }

        $password = $this->option('password') ?: Env::get('OWNER_PASSWORD');

        if (! is_string($password) || $password === '') {
            if (! $this->input->isInteractive()) {
                $this->components->error('A password is required. Provide --password or set OWNER_PASSWORD.');

                return self::FAILURE;
            }

            $password = $this->secret('Owner password (minimum 12 characters)');
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($existing?->id),
            ],
            'password' => ['required', 'string', Password::min(12)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $attributes = [
            'name' => trim((string) $name),
            'email' => Str::lower(trim((string) $email)),
            'password' => $password,
        ];

        if ($existing === null) {
            $owner = User::query()->create($attributes);
            $owner->forceFill(['email_verified_at' => now()])->save();
        } else {
            $existing->forceFill([
                ...$attributes,
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ])->save();
        }

        $this->components->info("Owner account ready: {$attributes['email']}");

        return self::SUCCESS;
    }
}
