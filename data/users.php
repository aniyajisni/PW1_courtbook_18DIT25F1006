<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: [Your Registration Number]
 * Class: [Your Class]
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

function getUsers(): array
{
    return [
        [
            'name'         => 'Aiman Hakim',
            'regNo'        => '18DDT24F1001',
            'email'        => 'student1@courtbook.test',
            // Hash generated via password_hash('CourtPass101!', PASSWORD_DEFAULT)
            'passwordHash' => 'PASTE_HASH_FOR_ACCOUNT_1',
        ],
        [
            'name'         => 'Nurul Izzah',
            'regNo'        => '18DDT24F1002',
            'email'        => 'student2@courtbook.test',
            // Hash generated via password_hash('CourtPass202!', PASSWORD_DEFAULT)
            'passwordHash' => 'PASTE_HASH_FOR_ACCOUNT_2',
        ],
        [
            'name'         => 'Danish Irfan',
            'regNo'        => '18DDT24F1003',
            'email'        => 'student3@courtbook.test',
            // Hash generated via password_hash('CourtPass303!', PASSWORD_DEFAULT)
            'passwordHash' => 'PASTE_HASH_FOR_ACCOUNT_3',
        ],
    ];
}

$users = getUsers();