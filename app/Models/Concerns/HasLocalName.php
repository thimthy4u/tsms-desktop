<?php

namespace App\Models\Concerns;

trait HasLocalName
{
    /** Khmer name in Khmer mode, English name otherwise (falls back to the other one if empty). */
    public function localName(): string
    {
        $km = app()->getLocale() === 'km';

        return (string) ($km ? ($this->name_km ?: $this->name_en) : ($this->name_en ?: $this->name_km));
    }
}
