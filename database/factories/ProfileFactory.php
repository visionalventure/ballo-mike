<?php

namespace Database\Factories;

use App\Domain\Identity\Models\User;
use App\Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Profile> Callers must supply country_id; there is no default country. */
class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        $name = 'Example '.fake()->unique()->firstName();

        return [
            'owner_id' => User::factory(),
            'display_name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'description' => 'Fictional description used only in tests.',
        ];
    }
}
