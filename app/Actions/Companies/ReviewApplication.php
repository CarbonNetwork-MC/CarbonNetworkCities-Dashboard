<?php

namespace App\Actions\Companies;

use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Models\CompanyApplication;
use App\Models\User;
use App\Services\CitiesEvents;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Lets the municipality decide about an application. */
class ReviewApplication
{
    /** ApplicationReviewedHandler in Cities listens to the same type and tells the player. */
    public const EVENT_TYPE = 'APPLICATION_REVIEWED';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @param  string|null  $reason  why it is rejected, or null to approve it
     *
     * @throws ValidationException when someone else decided already or the player withdrew it
     */
    public function handle(User $actor, int $applicationId, ?string $reason): void
    {
        DB::transaction(function () use ($actor, $applicationId, $reason): void {
            $application = self::lock($applicationId, ApplicationStatus::Pending);
            $application->update([
                'status' => $reason === null ? ApplicationStatus::Approved : ApplicationStatus::Rejected,
                'reason' => $reason, 'reviewed_by_user_uuid' => $actor->uuid, 'reviewed_at' => now(),
            ]);
            StaffAudit::record(
                $actor, $reason === null ? AuditAction::CompanyApplicationApproved : AuditAction::CompanyApplicationRejected,
                $application, after: $reason === null ? null : ['reason' => $reason], playerUuid: $application->player_uuid,
            );
        });
        $this->citiesEvents->send(self::EVENT_TYPE, $applicationId);
    }

    /** @throws ValidationException when it has another status in the meantime */
    public static function lock(int $applicationId, ApplicationStatus ...$allowed): CompanyApplication
    {
        $application = CompanyApplication::query()->lockForUpdate()->findOrFail($applicationId);
        if (! in_array($application->status, $allowed, true)) {
            throw ValidationException::withMessages(['application' => __('dashboard.applications.status_changed')]);
        }

        return $application;
    }
}
