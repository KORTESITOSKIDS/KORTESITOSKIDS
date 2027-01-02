<?php

// The booking rules in one place (RQ-09), so the salon can change them without touching the logic.
return [

    // Weeks open for booking, counting the current one (Monday to Sunday, on the business's clock).
    'weeks' => 1,

    // A booking starts at least this many minutes after now.
    'notice_min' => 120,

    // Minutes a held time stays reserved while the client confirms.
    'hold_min' => 10,

    // Minutes between one start time and the next.
    'step_min' => 30,

    // Minutes before the appointment that its WhatsApp reminder goes out.
    'reminder_min' => 120,

];
