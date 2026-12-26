<?php

namespace App\Livewire\System;

use App\Application\System\Queries\GetSystemStatus;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class FoundationStatus extends Component
{
    public function render(GetSystemStatus $query): View
    {
        return view('livewire.system.foundation-status', ['platform' => $query->execute()]);
    }
}
