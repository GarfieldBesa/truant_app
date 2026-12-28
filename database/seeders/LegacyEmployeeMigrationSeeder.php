<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LegacyEmployeeMigrationSeeder extends Seeder
{
    /**
     * Legacy employee records migrated from the old system.
     * Excludes test/admin rows (garfieldadmin, tester, besataylor, employee, besa).
     * Erick Bay-an & ANDREI CARDOZA use placeholder birthdate 2000-01-01 (legacy value was 0000-00-00).
     */
    public static function records(): array
    {
        return [
            [
                'first_name' => 'Marisol',
                'last_name' => 'Mejica',
                'address' => '23 South Drive Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1998-11-04',
                'mobile_number' => '09995174837',
            ],
            [
                'first_name' => 'Mark Kevin',
                'last_name' => 'Caballero',
                'address' => 'Pao Manaoag, Pangasinan',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1996-04-11',
                'mobile_number' => '09709994906',
            ],
            [
                'first_name' => 'Maria Angelica Kate',
                'last_name' => 'Evangelista',
                'address' => '#7B Caguioa Road ABCR, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2000-12-11',
                'mobile_number' => '09307536026',
            ],
            [
                'first_name' => 'Rocel',
                'last_name' => 'Caballero',
                'address' => '440 Camp Allen, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1985-06-21',
                'mobile_number' => '09930256693',
            ],
            [
                'first_name' => 'Kian Aldous',
                'last_name' => 'Fagela',
                'address' => '#97 Brookspoint Aurora Hill, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2001-12-25',
                'mobile_number' => '09386280135',
            ],
            [
                'first_name' => 'Ester',
                'last_name' => 'Concepcion',
                'address' => '#7B Caguioa Road, ABCR, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1978-11-05',
                'mobile_number' => '09422170665',
            ],
            [
                'first_name' => 'Erwin',
                'last_name' => 'Vergara',
                'address' => '#329 Lower Magsaysay Avenue, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2000-01-17',
                'mobile_number' => '09762211067',
            ],
            [
                'first_name' => 'Elaine Joy',
                'last_name' => 'Daniel',
                'address' => 'JC-305-1 Pico KM 5, La Trinidad Benguet',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1995-10-20',
                'mobile_number' => '09759322785',
            ],
            [
                'first_name' => 'Jandec Kyle',
                'last_name' => 'Dela Cruz',
                'address' => 'New Lucban, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1999-04-08',
                'mobile_number' => '09929794357',
            ],
            [
                'first_name' => 'Adrin Dave',
                'last_name' => 'Gonnad',
                'address' => '384 Loakan Magsaysay, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2002-04-09',
                'mobile_number' => '09813232274',
            ],
            [
                'first_name' => 'Peter Gabriel',
                'last_name' => 'Joven',
                'address' => '#80 Siapno Road Pacdal, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1993-05-01',
                'mobile_number' => '09288531005',
            ],
            [
                'first_name' => 'Virgilio Kristiann',
                'last_name' => 'Joven',
                'address' => '#80 Siapno Road, Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2004-08-28',
                'mobile_number' => '09608399369',
            ],
            [
                'first_name' => 'Alvin',
                'last_name' => 'Amos',
                'address' => 'Agat Sison, Pangasinan',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2002-02-08',
                'mobile_number' => '09634800516',
            ],
            [
                'first_name' => 'deon',
                'last_name' => 'galpo',
                'address' => 'baguio',
                'pin_location' => 'baguio',
                'birthdate' => '2022-09-11',
                'mobile_number' => '',
            ],
            [
                'first_name' => 'iggy',
                'last_name' => 'iggy',
                'address' => 'baguio',
                'pin_location' => 'baguio',
                'birthdate' => '2025-09-04',
                'mobile_number' => '',
            ],
            [
                'first_name' => 'Rosalio',
                'last_name' => 'Molina',
                'address' => 'Corcordia, Bolinao, Pangasinan',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '1999-08-16',
                'mobile_number' => '09705094654',
            ],
            [
                'first_name' => 'JOZEL',
                'last_name' => 'EVANGELISTA',
                'address' => 'Caguioa',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '1999-06-19',
                'mobile_number' => '09090280538',
            ],
            [
                'first_name' => 'zaigial gian',
                'last_name' => 'galpo',
                'address' => 'crystal cave',
                'pin_location' => 'crystal cave',
                'birthdate' => '2011-04-10',
                'mobile_number' => '09473841793',
            ],
            [
                'first_name' => 'Angel',
                'last_name' => 'Molina',
                'address' => 'BOLINAO PANGASINAN',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2002-07-29',
                'mobile_number' => '09925621659',
            ],
            [
                'first_name' => 'Jermain Glen',
                'last_name' => 'Terredana',
                'address' => 'Cavite',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '2001-03-04',
                'mobile_number' => '',
            ],
            [
                'first_name' => 'Erick',
                'last_name' => 'Bay-an',
                'address' => 'Baguio City',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2000-01-01', // Placeholder for legacy 0000-00-00
                'mobile_number' => '',
            ],
            [
                'first_name' => 'Justyn',
                'last_name' => 'Concepcion',
                'address' => 'Caguioa St',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2006-08-13',
                'mobile_number' => '09770486681',
            ],
            [
                'first_name' => 'Kyle Rose',
                'last_name' => 'Evangelista',
                'address' => 'Caguioa',
                'pin_location' => 'Crystal Cave',
                'birthdate' => '2008-06-21',
                'mobile_number' => '',
            ],
            [
                'first_name' => 'Aivee',
                'last_name' => 'Racuya',
                'address' => 'AMSING, PACDAL',
                'pin_location' => 'TRINIDAD',
                'birthdate' => '1991-06-22',
                'mobile_number' => '09487504576',
            ],
            [
                'first_name' => 'Fidel',
                'last_name' => 'Caballero',
                'address' => 'Pao Manaoag Pangasinan',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '1992-05-11',
                'mobile_number' => '09513103022',
            ],
            [
                'first_name' => 'RYAN RALPH',
                'last_name' => 'VINOYA',
                'address' => 'TONDO MANILA',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '1996-08-17',
                'mobile_number' => '',
            ],
            [
                'first_name' => 'ROSALINDA',
                'last_name' => 'IBANEZ',
                'address' => 'BOLINAO PANGASINAN',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '2001-06-19',
                'mobile_number' => '',
            ],
            [
                'first_name' => 'JONELO',
                'last_name' => 'DEL ROSARIO',
                'address' => 'BAGUIO CITY',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '1989-07-05',
                'mobile_number' => '',
            ],
            [
                'first_name' => 'ANDREI',
                'last_name' => 'CARDOZA',
                'address' => 'TARLAC',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '2000-01-01', // Placeholder for legacy 0000-00-00
                'mobile_number' => '',
            ],
            [
                'first_name' => 'Drei',
                'last_name' => 'Cardoza',
                'address' => 'Moncada, Tarlac Poblacion 3',
                'pin_location' => 'Baguio city',
                'birthdate' => '2008-04-28',
                'mobile_number' => '09770486681',
            ],
            [
                'first_name' => 'FRANKLIN',
                'last_name' => 'SIMEON',
                'address' => 'ALNO PIREL, LA TRINIDAD BENGUET',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '1994-03-20',
                'mobile_number' => '09774296825',
            ],
            [
                'first_name' => 'DREANZEL CORBIN',
                'last_name' => 'PASCUA',
                'address' => 'BAKAKENG CENTRAL, BAGUIO CITY',
                'pin_location' => 'CRYSTAL CAVE',
                'birthdate' => '2000-03-29',
                'mobile_number' => '09770613255',
            ],
        ];
    }

    public static function normalizeLastName(string $lastName): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($lastName));
    }

    public function run(): void
    {
        $records = self::records();

        // Count normalized last names to identify duplicates
        $lastNameCounts = [];
        foreach ($records as $record) {
            $key = self::normalizeLastName($record['last_name']);
            $lastNameCounts[$key] = ($lastNameCounts[$key] ?? 0) + 1;
        }

        // Index existing locations case-insensitively by name
        $locationsByName = Location::all()
            ->keyBy(fn (Location $location) => strtolower(trim($location->name)));

        $created = 0;
        $existing = 0;
        $locationsLinked = 0;

        DB::transaction(function () use ($records, $lastNameCounts, $locationsByName, &$created, &$existing, &$locationsLinked) {
            foreach ($records as $record) {
                $cleanLastName = self::normalizeLastName($record['last_name']);
                $isDuplicate = ($lastNameCounts[$cleanLastName] ?? 0) > 1;

                $firstInitial = strtolower(substr(trim($record['first_name']), 0, 1));
                $username = ($isDuplicate ? $firstInitial . $cleanLastName : $cleanLastName) . '.garfield';
                $password = Carbon::parse($record['birthdate'])->format('mdY') . $cleanLastName;

                $employee = Employee::firstOrCreate(
                    ['username' => $username],
                    [
                        'first_name' => $record['first_name'],
                        'last_name' => $record['last_name'],
                        'address' => $record['address'],
                        'birthdate' => $record['birthdate'],
                        'mobile_number' => $record['mobile_number'],
                        'password' => $password,
                        'roles' => ['timesheet_portal'],
                    ]
                );

                if ($employee->wasRecentlyCreated) {
                    $created++;
                } else {
                    $existing++;
                }

                $locationKey = strtolower(trim($record['pin_location']));
                if (isset($locationsByName[$locationKey])) {
                    $employee->locations()->syncWithoutDetaching([$locationsByName[$locationKey]->id]);
                    $locationsLinked++;
                }
            }
        });

        $this->command?->info("Legacy employee migration complete: {$created} created, {$existing} already existed, {$locationsLinked} linked to assigned location.");
    }
}
