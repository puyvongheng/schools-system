<?php

use App\Models\UserInformation\UserInformation;

$targetUsers = [1, 36, 42];

foreach ($targetUsers as $uid) {
    $infos = UserInformation::where('user_id', $uid)->orderBy('id')->get();
    if ($infos->count() > 1) {
        $primary = $infos->shift();
        echo "User $uid: Keeping {$primary->id}\n";
        foreach ($infos as $dup) {
            $dup->user_id = null;
            $dup->save();
            echo "  Detached ID {$dup->id}\n";
        }
    }
}
