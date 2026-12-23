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
            'passwordHash' => '$2y$12$9ZTGrP745g3oVg.YnfT6kOSoNIlrg2Z5So.SYYKHVUN7aC8.l.iNe',
        ],
        [
            'name'         => 'Nurul Izzah',
            'regNo'        => '18DDT24F1002',
            'email'        => 'student2@courtbook.test',
            // Hash generated via password_hash('CourtPass202!', PASSWORD_DEFAULT)
            'passwordHash' => '$2y$12$uRq30zyfVRvo1/4fogMt..OGDFdch2vassNZZFowu.DqwSmO/tqTi',
        ],
        [
            'name'         => 'Danish Irfan',
            'regNo'        => '18DDT24F1003',
            'email'        => 'student3@courtbook.test',
            // Hash generated via password_hash('CourtPass303!', PASSWORD_DEFAULT)
            'passwordHash' => '$2y$12$mFaYLqGEZz6ZYdnzo.xkoelABpMVqYlCY.YdPZ6fwoy1y30KGFO.m',
        ],
    ];
}

$users = getUsers();