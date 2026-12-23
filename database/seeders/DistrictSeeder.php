<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

/**
 * Sri Lanka's 25 districts, by province, with their main towns (CHK-2).
 * Safe to run again: rows are matched by name.
 *
 * The town list and postal codes are a starting set taken from public
 * listings. Check them against Sri Lanka Post's directory and extend the
 * list before launch.
 */
class DistrictSeeder extends Seeder
{
    /** @var array<string, array<string, array<string, string|null>>> province => district => town => postal code */
    private const array AREAS = [
        'Western' => [
            'Colombo' => [
                'Colombo 01' => '00100', 'Colombo 03' => '00300', 'Colombo 04' => '00400',
                'Colombo 05' => '00500', 'Colombo 06' => '00600', 'Colombo 07' => '00700',
                'Colombo 08' => '00800', 'Colombo 10' => '01000', 'Colombo 13' => '01300',
                'Battaramulla' => '10120', 'Dehiwala' => '10350', 'Homagama' => '10200',
                'Maharagama' => '10280', 'Moratuwa' => '10400', 'Mount Lavinia' => '10370',
                'Nugegoda' => '10250', 'Sri Jayawardenepura Kotte' => '10100',
            ],
            'Gampaha' => [
                'Gampaha' => '11000', 'Ja-Ela' => '11350', 'Kelaniya' => '11600',
                'Minuwangoda' => '11550', 'Negombo' => '11500', 'Wattala' => '11300',
            ],
            'Kalutara' => [
                'Beruwala' => '12070', 'Horana' => '12400', 'Kalutara' => '12000',
                'Matugama' => '12100', 'Panadura' => '12500',
            ],
        ],
        'Central' => [
            'Kandy' => ['Gampola' => '20500', 'Kandy' => '20000', 'Katugastota' => '20800', 'Peradeniya' => '20400'],
            'Matale' => ['Dambulla' => '21100', 'Matale' => '21000'],
            'Nuwara Eliya' => ['Hatton' => '22000', 'Nuwara Eliya' => '22200'],
        ],
        'Southern' => [
            'Galle' => ['Ambalangoda' => '80300', 'Galle' => '80000', 'Hikkaduwa' => '80240'],
            'Matara' => ['Matara' => '81000', 'Weligama' => '81700'],
            'Hambantota' => ['Hambantota' => '82000', 'Tangalle' => '82200', 'Tissamaharama' => '82600'],
        ],
        'Northern' => [
            'Jaffna' => ['Jaffna' => '40000', 'Point Pedro' => null],
            'Kilinochchi' => ['Kilinochchi' => '44000'],
            'Mannar' => ['Mannar' => '41000'],
            'Vavuniya' => ['Vavuniya' => '43000'],
            'Mullaitivu' => ['Mullaitivu' => '42000'],
        ],
        'Eastern' => [
            'Batticaloa' => ['Batticaloa' => '30000', 'Kattankudy' => null],
            'Ampara' => ['Ampara' => '32000', 'Kalmunai' => null],
            'Trincomalee' => ['Kinniya' => null, 'Trincomalee' => '31000'],
        ],
        'North Western' => [
            'Kurunegala' => ['Kuliyapitiya' => null, 'Kurunegala' => '60000'],
            'Puttalam' => ['Chilaw' => '61000', 'Puttalam' => '61300'],
        ],
        'North Central' => [
            'Anuradhapura' => ['Anuradhapura' => '50000'],
            'Polonnaruwa' => ['Polonnaruwa' => '51000'],
        ],
        'Uva' => [
            'Badulla' => ['Badulla' => '90000', 'Bandarawela' => '90100', 'Ella' => null],
            'Monaragala' => ['Monaragala' => '91000', 'Wellawaya' => null],
        ],
        'Sabaragamuwa' => [
            'Ratnapura' => ['Balangoda' => '70100', 'Embilipitiya' => '70200', 'Ratnapura' => '70000'],
            'Kegalle' => ['Kegalle' => '71000', 'Mawanella' => '71500'],
        ],
    ];

    public function run(): void
    {
        foreach (self::AREAS as $province => $districts) {
            foreach ($districts as $name => $towns) {
                $district = District::query()->updateOrCreate(['name' => $name], ['province' => $province]);

                foreach ($towns as $town => $postalCode) {
                    City::query()->updateOrCreate(
                        ['district_id' => $district->id, 'name' => $town],
                        ['postal_code' => $postalCode],
                    );
                }
            }
        }
    }
}
