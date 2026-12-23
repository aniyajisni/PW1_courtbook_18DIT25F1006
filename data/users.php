php -r "echo password_hash('AliCourt#2026', PASSWORD_DEFAULT) . PHP_EOL;"
php -r "echo password_hash('SitiCourt#2026', PASSWORD_DEFAULT) . PHP_EOL;"
php -r "echo password_hash('RajanCourt#2026', PASSWORD_DEFAULT) . PHP_EOL;"
<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: 18DIT25F1006
 * Class: DIT2B
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

// Password hashes generated via password_hash(..., PASSWORD_DEFAULT)
return [
    [
        'id' => 'U01',
        'name' => 'Ali Ahmad',
        'email' => 'ali.ahmad@courtbook.edu.my',
        'passwordHash' => '$2y$12$jhx5NcRnkJLqUliKXnc3kuISKRme.pGjwnGok.LAK2U1ZOEfML1Om',
    ],
    [
        'id' => 'U02',
        'name' => 'Siti Nur',
        'email' => 'siti.nur@courtbook.edu.my',
        'passwordHash' => '$2y$12$UOp27Cc8.I48i9VyXRbggO1.zPU0h7wK0RVdnsnlb3Gus3GT3TgjS',
    ],
    [
        'id' => 'U03',
        'name' => 'Rajan Kumar',
        'email' => 'rajan.kumar@courtbook.edu.my',
        'passwordHash' => '$2y$12$7c1xSX3.ZQWdEt9RLLtpLOYuypoV/5wSFdT8onGjzCxmqGF2PUlNu',
    ],
];