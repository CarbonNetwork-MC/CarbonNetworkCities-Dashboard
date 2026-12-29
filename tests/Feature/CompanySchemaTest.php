<?php

use App\Enums\CompanyAction;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Player;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

function companyPlayer(string $username): Player
{
    return Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => $username]);
}

function createCompany(string $number = '12345678', string $name = 'Bakery'): Company
{
    return Company::query()->create(['coc_number' => $number, 'name' => $name]);
}

it('connects a company to its owner, employees and history', function () {
    $owner = companyPlayer('Owner');
    $manager = companyPlayer('Manager');
    $company = createCompany();
    $company->owner()->associate($owner)->save();
    $company->employees()->attach($manager, ['role' => CompanyRole::Manager->value]);
    $company->history()->create([
        'action' => CompanyAction::Hired,
        'player_uuid' => $manager->uuid,
        'role' => CompanyRole::Manager,
        'actor_player_uuid' => $owner->uuid,
    ]);

    $company = $company->fresh();
    $entry = $company->history->sole();

    expect($company->owner->username)->toBe('Owner')
        ->and($company->employees->sole()->pivot->role)->toBe('manager')
        ->and($company->closed_at)->toBeNull()
        ->and($entry->action)->toBe(CompanyAction::Hired)
        ->and($entry->player->username)->toBe('Manager')
        ->and($entry->actor->username)->toBe('Owner')
        ->and($entry->created_at)->not->toBeNull();
});

it('records who gave a KvK card to whom', function () {
    $manager = companyPlayer('Manager');
    $official = companyPlayer('Official');
    $company = createCompany();
    $company->history()->create([
        'action' => CompanyAction::CardIssued,
        'player_uuid' => $manager->uuid,
        'role' => CompanyRole::Manager,
        'actor_player_uuid' => $official->uuid,
    ]);

    $entry = $company->history()->sole();

    expect($entry->action)->toBe(CompanyAction::CardIssued)
        ->and($entry->player->username)->toBe('Manager')
        ->and($entry->actor->username)->toBe('Official');
});

it('refuses a number or name that is taken and an employee who already works there', function () {
    $company = createCompany();
    $employee = companyPlayer('Employee');
    $company->employees()->attach($employee, ['role' => 'employee']);

    expect(fn () => createCompany('12345678', 'Butcher'))->toThrow(QueryException::class)
        ->and(fn () => createCompany('87654321'))->toThrow(QueryException::class)
        ->and(fn () => $company->employees()->attach($employee, ['role' => 'manager']))->toThrow(QueryException::class);
});

it('keeps a company with plots or history', function () {
    $company = createCompany();
    $plot = createPlot();
    $plot->ownerCompany()->associate($company)->save();

    expect(fn () => $company->delete())->toThrow(QueryException::class)
        ->and($company->plots()->sole()->is($plot))->toBeTrue();

    $plot->ownerCompany()->dissociate()->save();
    $company->history()->create(['action' => CompanyAction::Registered]);

    expect(fn () => $company->delete())->toThrow(QueryException::class);
});

it('keeps the company and its history when players are removed', function () {
    $owner = companyPlayer('Owner');
    $employee = companyPlayer('Employee');
    $company = createCompany();
    $company->owner()->associate($owner)->save();
    $company->employees()->attach($employee, ['role' => 'employee']);
    $company->history()->create([
        'action' => CompanyAction::Hired,
        'player_uuid' => $employee->uuid,
        'actor_player_uuid' => $owner->uuid,
    ]);

    $owner->delete();
    $employee->delete();

    expect($company->fresh()->owner_player_uuid)->toBeNull()
        ->and($company->employees()->count())->toBe(0)
        ->and($company->history()->sole()->player_uuid)->toBeNull();
});
