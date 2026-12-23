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

function getCourts(): array
{
    return [
        [
            'id'         => 'BAD-A',
            'name'       => 'Badminton Court A',
            'type'       => 'Badminton',
            'normalRate' => 10.00,
            'peakRate'   => 15.00,
        ],
        [
            'id'         => 'BAD-B',
            'name'       => 'Badminton Court B',
            'type'       => 'Badminton',
            'normalRate' => 10.00,
            'peakRate'   => 15.00,
        ],
        [
            'id'         => 'FUT-A',
            'name'       => 'Futsal Court A',
            'type'       => 'Futsal',
            'normalRate' => 40.00,
            'peakRate'   => 60.00,
        ],
        [
            'id'         => 'TAK-A',
            'name'       => 'Sepak Takraw Court A',
            'type'       => 'Sepak Takraw',
            'normalRate' => 12.00,
            'peakRate'   => 18.00,
        ],
        [
            'id'         => 'BSK-A',
            'name'       => 'Basketball Court A',
            'type'       => 'Basketball',
            'normalRate' => 30.00,
            'peakRate'   => 45.00,
        ],
    ];
}

$courts = getCourts();