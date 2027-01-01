<?php

use App\Actions\Companies\ReviewApplication;
use App\Enums\DashboardPermission;
use App\Models\CompanyApplication;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Lets the municipality approve or reject an application. */
new class extends Component
{
    #[Locked]
    public int $applicationId;

    public string $reason = '';

    public function mount(int $application): void
    {
        $this->applicationId = $application;
    }

    public function approve(ReviewApplication $reviewApplication): void
    {
        $this->authorize(DashboardPermission::ReviewApplications->value);
        $reviewApplication->handle(auth()->user(), $this->applicationId, null);
        Toaster::success(__('dashboard.applications.approved'));
    }

    public function reject(ReviewApplication $reviewApplication): void
    {
        $this->authorize(DashboardPermission::ReviewApplications->value);
        $this->reason = trim($this->reason);
        $this->validate(
            ['reason' => ['required', 'string', 'max:500']],
            attributes: ['reason' => __('dashboard.applications.reason')],
        );
        $reviewApplication->handle(auth()->user(), $this->applicationId, $this->reason);
        Toaster::success(__('dashboard.applications.rejected'));
    }

    public function render()
    {
        $application = CompanyApplication::query()
            ->with(['player', 'type', 'plot.region.city.country', 'reviewer', 'company'])->findOrFail($this->applicationId);

        return $this->view(['application' => $application])->title($application->name);
    }
};
