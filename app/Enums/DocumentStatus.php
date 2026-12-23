<?php

namespace App\Enums;

enum DocumentStatus: string
{
    /** The text is being read and prepared for searching. */
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Failed = 'failed';
}
