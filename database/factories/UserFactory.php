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
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::GUEST->value,
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * تحديد رتبة المستخدم
     */
    public function withRole(UserRole|string $role): static
    {
        return $this->state(fn () => [
            'role' => $role instanceof UserRole ? $role->value : $role,
        ]);
    }

    /**
     * مستخدم بحساب مدير عام
     */
    public function superAdmin(): static
    {
        return $this->withRole(UserRole::SUPER_ADMIN);
    }

    /**
     * مستخدم بحساب رئيس تحرير
     */
    public function chiefEditor(): static
    {
        return $this->withRole(UserRole::CHIEF_EDITOR);
    }

    /**
     * مستخدم بحساب محرر استوديو
     */
    public function editor(): static
    {
        return $this->withRole(UserRole::EDITOR);
    }

    /**
     * مستخدم بحساب مفهرس
     */
    public function cataloger(): static
    {
        return $this->withRole(UserRole::CATALOGER);
    }

    /**
     * مستخدم بحساب ناسخ
     */
    public function transcriber(): static
    {
        return $this->withRole(UserRole::TRANSCRIBER);
    }

    /**
     * مستخدم بحساب باحث موثق
     */
    public function verifiedResearcher(): static
    {
        return $this->withRole(UserRole::VERIFIED_RESEARCHER);
    }

    /**
     * مستخدم بحساب باحث مسجل
     */
    public function researcher(): static
    {
        return $this->withRole(UserRole::RESEARCHER);
    }

    /**
     * مستخدم بحساب زائر
     */
    public function guest(): static
    {
        return $this->withRole(UserRole::GUEST);
    }

    /**
     * مستخدم بحساب مجمد
     */
    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
