<?php

namespace App\Repairs;

enum PriceAnswer: string
{
    case None = 'none';
    case Waiting = 'waiting';
    case Accepted = 'accepted';
    case Declined = 'declined';
}
