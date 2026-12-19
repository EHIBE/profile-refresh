<?php

declare(strict_types=1);

namespace App\Features\Home\Http\Controllers;

use Illuminate\Contracts\View\View;

final class ShowHomeController
{
    public function __invoke(): View
    {
        return view('home::welcome');
    }
}
