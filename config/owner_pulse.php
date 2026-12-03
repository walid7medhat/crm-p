<?php

return [

    /*
    | Every super_admin can open Activity Update, and so can this user.
    | Each person closes their own copy. Closing does not clear it for anyone else.
    | This id is also the cursor used when a contact result arrives in the
    | same moment as a stage change.
    */
    'owner_user_id' => (int) env('OWNER_PULSE_USER_ID', 30),

    'page_size' => 25,

];
