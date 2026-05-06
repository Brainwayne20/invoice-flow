<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Facades\Auth;

class Tenant
{
    /**
     * Get current logged-in user's company ID
     */
    public static function id(): ?int
    {
        return Auth::guard('web')->user()?->company_id;
    }

    /**
     * Get current company model safely
     */
    public static function company(): ?Company
    {
        $user = Auth::guard('web')->user();

        if (!$user || !$user->company_id) {
            return null;
        }

        return Company::where('id', $user->company_id)->first();
    }

    /**
     * Abort request if no valid tenant exists
     */
    public static function abortIfMissing(): void
    {
        if (!Auth::guard('web')->check()) {
            abort(403, 'Not authenticated.');
        }

        $company = self::company();

        if (!$company) {
            abort(403, 'No company assigned to this user.');
        }
    }
}