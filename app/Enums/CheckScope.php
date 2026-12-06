<?php

namespace App\Enums;

enum CheckScope: string
{
    case Server = 'server';
    case Application = 'application';
    case Http = 'http';
}
