<?php

namespace App\Enums;

enum ReminderStatus: string
{
    /** Waiting for the queue worker. */
    case Queued = 'queued';

    /** Written, but no person has checked it yet. */
    case Ready = 'ready';

    case Failed = 'failed';

    /** A staff member read it, changed it if needed, and approved it. */
    case Approved = 'approved';
}
