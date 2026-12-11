<?php

declare(strict_types=1);

namespace App\Enums;

enum WritingOperation: string
{
    case Generate = 'generate';
    case Rewrite = 'rewrite';
    case Improve = 'improve';
}
