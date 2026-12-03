<?php

return [

    /*
    | Every super_admin can open Activity Update.
    | This id is only the original owner cursor used when a contact result
    | arrives in the same moment as a stage change. It does not grant or deny access.
    */
    'owner_user_id' => (int) env('OWNER_PULSE_USER_ID', 30),

    'page_size' => 25,

];
