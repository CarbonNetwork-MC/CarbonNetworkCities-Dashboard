<?php

namespace App\Actions\Bank;

use App\Enums\AuditAction;
use App\Models\PinConsole;
use App\Models\User;
use App\Services\CitiesEvents;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;

class SetPinConsoleActive
{
    /** PinConsolesInvalidationHandler in Cities listens to the same type. */
    private const EVENT_TYPE = 'PIN_CONSOLES_CHANGED';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /** Turns a PIN console on or off. Returns false when it already was, or when it was removed. */
    public function handle(User $actor, int $consoleId, bool $active): bool
    {
        $changed = DB::transaction(function () use ($actor, $consoleId, $active): bool {
            $console = PinConsole::query()->lockForUpdate()->find($consoleId);
            if ($console === null || $console->is_active === $active) {
                return false;
            }

            $console->update(['is_active' => $active]);
            StaffAudit::record(
                $actor, $active ? AuditAction::PinConsoleTurnedOn : AuditAction::PinConsoleTurnedOff, $console,
                ['is_active' => ! $active], ['is_active' => $active],
            );

            return true;
        });
        if ($changed) {
            $this->citiesEvents->send(self::EVENT_TYPE, $consoleId);
        }

        return $changed;
    }
}
