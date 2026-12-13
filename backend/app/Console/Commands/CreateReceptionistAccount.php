<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

#[Signature('create:receptionist')]
#[Description('This command create a receptionist account')]
class CreateReceptionistAccount extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = $this->ask('what is his/her name?');
        $email = $this->ask('what is his/her email? (unique)');
        $password = $this->ask('what is his/her password? (at least 8 charachter)');
        $otp = (string) random_int(100000, 999999);

        $validated = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password
            ],
            [
                'name' => ['required', 'string', 'max:60'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8']
            ]
        );

        if ($validated->fails()){
            $this->error('Validation Failed!');
            foreach($validated->errors()->all() as $error){
                $this->error($error);
            }
            return;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'otp' => Hash::make($otp),
            'role' => 'receptionist',
            'is_active' => true,
        ]);

        $this->info('creating receptionist user....');
    }
}
