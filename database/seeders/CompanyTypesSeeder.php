<?php

namespace Database\Seeders;

use App\Enums\CompanyFunction;
use App\Models\CompanyType;
use App\Models\ItemCategory;
use Illuminate\Database\Seeder;

/** Adds the standard types. Types that already exist are kept, because staff can change them on the Dashboard. */
class CompanyTypesSeeder extends Seeder
{
    /** In euros. */
    private const FEE = '500.00';

    /** The types that players can apply for, with the plots they need. */
    private const REQUESTABLE = [
        'FOOD' => ['Food', ['store']],
        'SUPER' => ['Supermarket', ['store']],
        'LIQO' => ['Drinks', ['store']],
        'CLOTH' => ['Clothing', ['store']],
        'PHAR' => ['Pharmacy', ['store']],
        'TOOL' => ['Tools', ['store']],
        'JEWEL' => ['Jeweller', ['store']],
        'UNIQ' => ['Unique idea', ['store', 'office', 'other']],
    ];

    /** These have too little to do for now. Staff can open them on the Dashboard. */
    private const LATER = [
        'FIRE' => ['Fireworks', ['store', 'factory']],
        'LAUND' => ['Laundry', ['store']],
        'GARA' => ['Garage', ['store', 'factory']],
        'CASI' => ['Casino', ['store']],
        'FARM' => ['Farm', ['farm']],
        'FACT' => ['Factory', ['factory']],
        'LAW' => ['Law firm', ['office']],
    ];

    public function run(): void
    {
        foreach (self::REQUESTABLE as $code => [$name, $plotTypes]) {
            $this->add($code, $name, $plotTypes, ['is_requestable' => true, 'sells_everything' => $code === 'UNIQ']);
        }
        foreach (self::LATER as $code => [$name, $plotTypes]) {
            $this->add($code, $name, $plotTypes, []);
        }
        $this->add('WHOLESALE', 'Wholesaler', ['store', 'factory', 'other'], [
            'function' => CompanyFunction::Wholesale, 'fee' => '0.00', 'sells_everything' => true,
        ]);
        $this->add('HOLDING', 'Holding', ['office'], ['function' => CompanyFunction::Holding, 'is_requestable' => true]);
        foreach ([
            'MUNICIPALITY' => ['Municipality', CompanyFunction::Municipality],
            'BANK' => ['Bank', CompanyFunction::Bank],
            'COC' => ['Chamber of Commerce', CompanyFunction::ChamberOfCommerce],
        ] as $code => [$name, $function]) {
            $this->add($code, $name, ['office', 'other'], ['function' => $function, 'fee' => '0.00']);
        }
    }

    /**
     * @param  list<string>  $plotTypes
     * @param  array<string, mixed>  $values
     */
    private function add(string $code, string $name, array $plotTypes, array $values): void
    {
        $type = CompanyType::query()->firstOrCreate(
            ['code' => $code], ['name' => $name, 'plot_types' => $plotTypes, 'fee' => self::FEE, ...$values],
        );
        // The other categories do not exist until staff make them.
        if ($type->wasRecentlyCreated && in_array($code, ['FOOD', 'SUPER'], true)) {
            $type->categories()->attach(ItemCategory::query()->where('internal_key', 'food')->pluck('id'));
        }
    }
}
