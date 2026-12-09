<?php

use App\Models\CheckoutIdempotencyKey;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled housekeeping
|--------------------------------------------------------------------------
|
| Subscription expiry needs no job: validity is always evaluated against the
| clock (BR-073). Only old technical rows are pruned here.
|
*/

Schedule::command('model:prune', ['--model' => [CheckoutIdempotencyKey::class]])->daily();
Schedule::command('sanctum:prune-expired', ['--hours' => 24])->daily();
Schedule::command('auth:clear-resets')->daily();
