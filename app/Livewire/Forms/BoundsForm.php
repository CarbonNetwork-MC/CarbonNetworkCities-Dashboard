<?php

namespace App\Livewire\Forms;

use App\Models\Mine;
use App\Models\Plot;
use App\Models\Region;
use App\Support\BlockBounds;
use Livewire\Form;

/** The world and two corners of a region, plot or mine. Name the property `bounds` and show it with x-bounds-fields. */
class BoundsForm extends Form
{
    public string $world = '';

    /** @var array<string, string> */
    public array $corners = [];

    public function load(Region|Plot|Mine $area): void
    {
        $this->world = $area->world;
        foreach (['x', 'y', 'z'] as $axis) {
            $this->corners["{$axis}1"] = (string) $area->{"min_{$axis}"};
            $this->corners["{$axis}2"] = (string) $area->{"max_{$axis}"};
        }
    }

    /** @return array<string, list<string>> */
    public function fieldRules(): array
    {
        $rules = ['bounds.world' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._\/-]+$/D']];
        foreach (['x', 'y', 'z'] as $axis) {
            // The limits of Minecraft.
            $range = $axis === 'y' ? 'between:-2032,2031' : 'between:-30000000,30000000';
            $rules["bounds.corners.{$axis}1"] = $rules["bounds.corners.{$axis}2"] = ['required', 'integer', $range];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function fieldMessages(): array
    {
        return ['bounds.world.regex' => __('dashboard.world.world_format')];
    }

    /** @return array<string, string> */
    public function fieldNames(): array
    {
        $attributes = ['bounds.world' => __('dashboard.world.world')];
        foreach (['x', 'y', 'z'] as $axis) {
            $attributes["bounds.corners.{$axis}1"] = $attributes["bounds.corners.{$axis}2"] = $axis;
        }

        return $attributes;
    }

    /** Call it after the rules passed. */
    public function value(): BlockBounds
    {
        $corner = fn (int $number): array => [
            'x' => (int) $this->corners["x{$number}"],
            'y' => (int) $this->corners["y{$number}"],
            'z' => (int) $this->corners["z{$number}"],
        ];

        return new BlockBounds($this->world, $corner(1), $corner(2));
    }
}
