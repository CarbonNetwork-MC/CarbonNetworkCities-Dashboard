<?php

namespace App\Actions\Companies;

use App\Enums\AuditAction;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;

class SetWholesaler
{
    /**
     * Decides whether other companies can order here. Open orders stay when a company stops as a wholesaler. Returns
     * false when nothing changed.
     */
    public function handle(User $actor, int $companyId, bool $isWholesaler): bool
    {
        return DB::transaction(function () use ($actor, $companyId, $isWholesaler): bool {
            $company = ChangeCompany::lock($companyId);
            if ($company->is_wholesaler === $isWholesaler) {
                return false;
            }

            $company->update(['is_wholesaler' => $isWholesaler]);
            StaffAudit::record(
                $actor, AuditAction::CompanyWholesalerSet, $company,
                ['is_wholesaler' => ! $isWholesaler], ['is_wholesaler' => $isWholesaler],
            );

            return true;
        });
    }
}
