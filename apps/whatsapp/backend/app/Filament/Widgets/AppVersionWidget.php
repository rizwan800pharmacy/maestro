<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class AppVersionWidget extends Widget
{
    protected string $view = 'filament.widgets.app-version';

    protected int | string | array $columnSpan = 'full';
}
