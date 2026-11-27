<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class LiveMap extends Component
{
    public function render(): View
    {
        return view('livewire.map');
    }
}
