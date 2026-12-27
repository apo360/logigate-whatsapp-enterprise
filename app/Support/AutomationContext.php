<?php

namespace App\Support;

final class AutomationContext
{
    private int $depth = 0;

    public function depth(): int
    {
        return $this->depth;
    }

    public function run(int $depth, \Closure $work): mixed
    {
        $before = $this->depth;
        $this->depth = $depth;
        try {
            return $work();
        } finally {
            $this->depth = $before;
        }
    }
}
