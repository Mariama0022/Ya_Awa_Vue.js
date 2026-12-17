<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Créer un compte administrateur pour l’espace Awa';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nom complet'));
        $email = mb_strtolower(trim((string) $this->ask('Adresse email')));
        $phone = trim((string) $this->ask('Téléphone (facultatif)'));
        $phone = $phone === '' ? null : $phone;

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'phone' => $phone],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser !== null && ! $this->confirm('Ce compte existe déjà. Le promouvoir administrateur et remplacer son mot de passe ?')) {
            $this->comment('Aucune modification effectuée.');

            return self::SUCCESS;
        }

        $passwordRules = Password::min(12)->mixedCase()->letters()->numbers()->symbols();
        $password = (string) $this->secret('Mot de passe (12 caractères minimum)');
        $passwordConfirmation = (string) $this->secret('Confirmer le mot de passe');

        $passwordValidator = Validator::make(
            ['password' => $password, 'password_confirmation' => $passwordConfirmation],
            ['password' => ['required', 'confirmed', $passwordRules]],
        );

        if ($passwordValidator->fails()) {
            foreach ($passwordValidator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = $existingUser ?? new User;
        $user->name = $name;
        $user->email = $email;
        $user->phone = $phone;
        $user->password = Hash::make($password);
        $user->is_admin = true;
        $user->save();

        $this->info("Le compte administrateur {$email} est prêt.");

        return self::SUCCESS;
    }
}
