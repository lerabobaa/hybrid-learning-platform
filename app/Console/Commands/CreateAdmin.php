<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * The only way to create an administrator account.
 *
 * There is intentionally no web route for admin registration.
 */
class CreateAdmin extends Command
{
    /**
     * @var string
     */
    protected $signature = 'admin:create
                            {--name= : The administrator\'s name}
                            {--email= : The administrator\'s email address}
                            {--password= : The password (omit to be prompted securely)}';

    /**
     * @var string
     */
    protected $description = 'Create a new administrator account';

    public function handle(): int
    {
        $name = $this->option('name') ?? text(
            label: 'Name',
            required: true,
            validate: fn (string $value) => $this->firstError('name', $value),
        );

        $email = $this->option('email') ?? text(
            label: 'Email address',
            required: true,
            validate: fn (string $value) => $this->firstError('email', $value),
        );

        $email = strtolower(trim($email));

        $password = $this->option('password') ?? password(
            label: 'Password',
            required: true,
            validate: fn (string $value) => $this->firstError('password', $value),
            hint: 'At least 8 characters.',
        );

        if ($this->option('password') === null) {
            $confirmation = password(label: 'Confirm password', required: true);

            if (! hash_equals($password, $confirmation)) {
                $this->components->error('The passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            $this->rules(),
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $admin = Admin::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $this->components->info("Administrator [{$admin->email}] created. Sign in at ".route('admin.login'));

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', Password::defaults()],
        ];
    }

    /**
     * Validate a single field for interactive prompts.
     */
    protected function firstError(string $field, string $value): ?string
    {
        $value = $field === 'email' ? strtolower(trim($value)) : $value;

        return Validator::make([$field => $value], [$field => $this->rules()[$field]])
            ->errors()
            ->first($field) ?: null;
    }
}
