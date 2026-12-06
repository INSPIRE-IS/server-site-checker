<?php

namespace App\Enums;

enum CheckStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Passed = 'passed';
    case Warning = 'warning';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
