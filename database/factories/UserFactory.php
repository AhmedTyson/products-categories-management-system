<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    private const NAMES = [
        'Layla Haddad',
        'Omar Farouk',
        'Sofia Marchetti',
        'Daniel Whitfield',
        'Amina Yusuf',
        'Marcus Bell',
        'Priya Raghavan',
        'Tomás Ferreira',
        'Hannah Lindqvist',
        'Yusuf Demir',
        'Clara Bennett',
        'Ibrahim Nasser',
        'Elena Petrova',
        'Noah Kim',
        'Fatima Zahra',
        'Lucas Moreau',
        'Grace Okonkwo',
        'Rafael Costa',
        'Ingrid Halvorsen',
        'Karim Mansour',
        'Emily Carter',
        'Chen Wei',
        'Nadia Belkacem',
        'Oliver Grant',
        'Aisha Rahman',
        'Jonas Weber',
        'Mei Lin',
        'Samuel Adeyemi',
        'Julia Novak',
        'Hana Suzuki',
        'Peter Novak',
        'Leila Haddadi',
        'Diego Alvarez',
        'Marta Kowalski',
        'Adam Fischer',
        'Nour El-Sayed',
        'Rebecca Shaw',
        'Viktor Petrov',
        'Salma Idrissi',
        'Ethan Brooks',
        'Chloé Dubois',
        'Ali Kaya',
        'Miriam Cohen',
        'Jack Sullivan',
        'Zainab Bello',
        'Felix Braun',
        'Ana Sousa',
        'Tariq Aziz',
        'Sophie Laurent',
        'Michael Osei',
        'Rania Khalil',
        'Ben Carter',
        'Yara Haddad',
        'Mateo Rossi',
        'Anna Lindberg',
        'Hassan Iqbal',
        'Laura Mendes',
        'Kwame Mensah',
        'Isabella Romano',
        'David Chen',
        'Farah Nasser',
        'Robert Hale',
        'Ayse Yilmaz',
        'Peter Lindgren',
        'Nadine Haddad',
        'Samir Fahmy',
        'Alice Turner',
        'Mohamed Diop',
        'Eva Nowak',
        'Christopher Reid',
        'Sara Behnam',
        'Tobias Klein',
        'Lina Haddad',
        'Andrew Walsh',
        'Mariam Saleh',
        'Victor Silva',
        'Emma Larsen',
        'Khalid Othman',
        'Nina Petrova',
        'Jonathan Meyer',
        'Aya Tanaka',
        'Sean Murphy',
        'Rasha Hamdan',
        'Patrick Nolan',
        'Dalia Mansour',
        'Erik Johansson',
        'Zeina Khoury',
        'Paul Adams',
        'Amina Diallo',
        'George Papadakis',
        'Sana Malik',
        'Henry Whitmore',
        'Leila Farsi',
        'Martin Novak',
        'Huda Rahman',
        'Simon Fletcher',
        'Reem Al-Sabah',
        'Oscar Lindberg',
        'Yasmin Karim',
        'Nathan Cole',
        'Aisha Bello',
        'Filip Novak',
        'Maya Chen',
        'Adrian Lopez',
        'Sofia Novak',
        'Emre Kaya',
        'Grace Mensah',
        'Ivan Horvat',
        'Laila Fahmy',
        'Daniel Osei',
        'Petra Novak',
        'Sami Haddad',
        'Clara Moreau',
        'Ravi Menon',
        'Elif Demir',
        'Thomas Berg',
        'Noor Haddad',
        'Alexei Volkov',
        'Fatou Ndiaye',
        'Gabriel Santos',
        'Ines Duarte',
        'Karim Haddad',
        'Louise Martin',
        'Ahmed Saleh',
        'Bianca Rossi',
        'Tom Becker',
        'Amara Okafor',
        'Julian Reyes',
        'Sofia Almeida',
        'Nadia Karam',
    ];

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(self::NAMES);
        [$first, $last] = explode(' ', $name, 2);

        return [
            'name' => $name,
            'email' => Str::lower(Str::ascii($first.'.'.$last)).'@example.com',
            'role' => UserRole::User->value,
            'token_version' => 1,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password@123'),
            'remember_token' => Str::random(10),
        ];
    }
}
