// Mirrors app/Http/Resources/UserResource.php.
export interface User {
    id: string;
    name: string;
    email: string;
    email_verified: boolean;
    base_currency: 'RON';
    salary_day: number;
    cycle_mode: 'salary' | 'calendar';
    include_carryover: boolean;
    timezone: string;
    onboarded_at: string | null;
}

export interface MessageResponse {
    message: string;
}
