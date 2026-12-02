<?php

namespace App\Enums;

/** What a "Reserve a seat" request asks for. */
enum RequestType: string
{
    case PublicSeat = 'public_seat';
    case PrivateSession = 'private_session';
}
