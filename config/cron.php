<?php

return [
    'secret' => env('CRON_SECRET'),
    // Giới hạn một request để tránh vượt thời gian function. Cron phút sau xử lý tiếp.
    'batch_size' => 100,
];
