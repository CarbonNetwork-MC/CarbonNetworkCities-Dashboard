<?php

namespace App\Actions\Companies;

use App\Enums\AuditAction;
use App\Enums\CompanyNotificationKind;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;

class SendCompanyMessage
{
    /** Lets staff write to the owner and managers. The message is a notification on the page of the company. */
    public function handle(User $actor, int $companyId, string $message): void
    {
        DB::transaction(function () use ($actor, $companyId, $message): void {
            $company = ChangeCompany::lock($companyId);
            $company->notifications()->create(['kind' => CompanyNotificationKind::Message, 'message' => $message]);
            StaffAudit::record($actor, AuditAction::CompanyMessageSent, $company, after: ['message' => $message]);
        });
    }
}
