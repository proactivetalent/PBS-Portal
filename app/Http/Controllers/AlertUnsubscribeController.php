<?php

namespace App\Http\Controllers;

use App\User;
use Illuminate\Http\Request;

/**
 * Signed link from alert emails. GET shows a confirm button (so mail
 * scanners that open links do not unsubscribe anyone); POST applies it.
 * Mail apps' one-click unsubscribe POSTs straight to the same signed URL.
 * "Stop alert emails" keeps alerts in the portal/app: sent_by = app.
 */
class AlertUnsubscribeController extends Controller
{
    public function show(Request $request, User $user)
    {
        return response()->view('emails.alerts.unsubscribe', [
            'user' => $user,
            'done' => false,
            'action' => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, User $user)
    {
        $current = $user->notifySettings;
        $flags = [];
        foreach (['dob', 'ecb', 'fdny', 'hpd', 'inspections', 'permits'] as $flag) {
            $flags[$flag] = $current ? (bool) $current->{$flag} : false;
        }
        $user->notifySettings()->updateOrCreate(['user_id' => $user->id], array_merge($flags, ['sent_by' => 'app']));

        if ($request->has('List-Unsubscribe')) {
            return response('', 200);
        }
        return response()->view('emails.alerts.unsubscribe', ['user' => $user, 'done' => true, 'action' => null]);
    }
}
