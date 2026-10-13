<?php

namespace App\Enums;

/**
 * Formules payantes d'un mariage. Prix, limites et arguments sont dans
 * config/ouiday.php (modifiables sans toucher au code).
 */
enum WeddingPlan: string
{
    case Essentiel = 'essentiel';
    case Premium = 'premium';
    case Prestige = 'prestige';

    public function label(): string
    {
        return $this->config('label');
    }

    /** Prix en francs CFA. */
    public function price(): int
    {
        return (int) $this->config('price');
    }

    /** Nombre maximum d'invitations (null = illimité). */
    public function maxGuests(): ?int
    {
        return $this->config('max_guests');
    }

    public function tagline(): string
    {
        return (string) $this->config('tagline');
    }

    /** @return list<string> */
    public function features(): array
    {
        return $this->config('features', []);
    }

    public function isHighlighted(): bool
    {
        return (bool) $this->config('highlight', false);
    }

    /** Ex : « 45 000 FCFA ». */
    public function formattedPrice(): string
    {
        return number_format($this->price(), 0, ',', ' ').' FCFA';
    }

    private function config(string $key, mixed $default = null): mixed
    {
        return config("ouiday.plans.{$this->value}.{$key}", $default);
    }
}
