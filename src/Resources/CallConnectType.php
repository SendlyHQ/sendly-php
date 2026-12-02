<?php

declare(strict_types=1);

namespace Sendly\Resources;

/**
 * How the person on a call placed with {@see Calls::clickToCall()} joins it,
 * for `connect.type`: `BROWSER` joins from your own web app with the call's
 * join token; `PHONE` has Sendly ring a phone first and dial the call's
 * number once it picks up.
 */
final class CallConnectType
{
    public const BROWSER = 'browser';
    public const PHONE = 'phone';
}
