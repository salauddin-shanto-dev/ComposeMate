<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskType: string
{
    case ProfessionalEmail = 'professional_email';
    case WorkplaceMessage = 'workplace_message';
    case JobApplication = 'job_application';
    case CustomerSupport = 'customer_support';

    public function label(): string
    {
        return match ($this) {
            self::ProfessionalEmail => 'professional email',
            self::WorkplaceMessage => 'workplace message',
            self::JobApplication => 'job application',
            self::CustomerSupport => 'customer support response',
        };
    }
}
