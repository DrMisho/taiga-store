<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ends a user's existing sign-ins: Sanctum tokens (mobile) and database
 * sessions (portals). Used on suspension and on password change/reset.
 */
class AccessRevoker
{
    /**
     * @param  string|null  $keepSessionId  Session that stays signed in (the one making the change).
     * @param  int|string|null  $keepTokenId  Token that stays valid (the one making the change).
     */
    public function revoke(User $user, ?string $keepSessionId = null, int|string|null $keepTokenId = null): void
    {
        $user->tokens()
            ->when($keepTokenId !== null, fn ($tokens) => $tokens->whereKeyNot($keepTokenId))
            ->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->when($keepSessionId !== null, fn ($sessions) => $sessions->where('id', '!=', $keepSessionId))
                ->delete();
        }
    }
}
