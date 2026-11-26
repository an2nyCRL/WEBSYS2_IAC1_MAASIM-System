<?php

namespace App\Enums;

enum Role: string
{
    case Pending = 'pending';
    case Admin = 'admin';
    case AccountManager = 'account_manager';
    case LeadDesigner = 'lead_designer';
    case ClientRep = 'client_rep';
    case ApiDeveloper = 'api_developer';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting Access',
            self::Admin => 'Agency Administrator',
            self::AccountManager => 'Account Manager',
            self::LeadDesigner => 'Lead Designer',
            self::ClientRep => 'Client Representative',
            self::ApiDeveloper => 'API Developer',
        };
    }
}
