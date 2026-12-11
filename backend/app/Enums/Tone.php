<?php

declare(strict_types=1);

namespace App\Enums;

enum Tone: string
{
    case Professional = 'professional';
    case Friendly = 'friendly';
    case Concise = 'concise';
    case Formal = 'formal';
    case Persuasive = 'persuasive';
    case Empathetic = 'empathetic';
}
