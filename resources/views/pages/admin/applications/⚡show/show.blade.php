@php($user = auth()->user())
@php($canViewPlot = $application->plot && $user->can(App\Enums\DashboardPermission::ViewPlots->value))
@php($canViewCompany = $application->company && $user->can(App\Enums\DashboardPermission::ViewCompanies->value))
@php($link = 'text-sm font-medium text-green-700 hover:underline dark:text-green-400')

<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.applications.index' => __('dashboard.applications.title')]" :title="$application->name" />

    @error('application')
        <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
    @enderror

    <x-card :title="__('dashboard.companies.details')">
        <x-area :rows="[
            __('dashboard.companies.status') => __('dashboard.applications.statuses.'.$application->status->value),
            __('dashboard.applications.player') => $application->player->username,
            __('dashboard.types.type') => $application->type->name,
            __('dashboard.applications.fee') => '€'.number_format((float) $application->fee, 2),
            __('dashboard.applications.plot') => $application->plot
                ? $application->plot->code.' · '.__('dashboard.world.plots.types.'.$application->plot->type->value)
                : __('dashboard.applications.plot_gone'),
            __('dashboard.world.city') => $application->plot
                ? $application->plot->region->city->display_name.', '.$application->plot->region->city->country->name : '–',
            __('dashboard.applications.sent_on') => $application->created_at?->format('d-m-Y H:i') ?? '–',
            ...($application->reviewed_at ? [
                __('dashboard.applications.reviewed_by') => ($application->reviewer->name ?? '–').', '.$application->reviewed_at->format('d-m-Y H:i'),
            ] : []),
            __('dashboard.applications.motivation') => $application->motivation,
            ...($application->reason === null ? [] : [__('dashboard.applications.reason') => $application->reason]),
        ]" />
        @if ($canViewPlot || $canViewCompany)
            <p class="mt-5 flex flex-wrap gap-5">
                @if ($canViewPlot)
                    <a href="{{ route('admin.plots.show', $application->plot_id) }}" class="{{ $link }}">{{ __('dashboard.applications.view_plot') }}</a>
                @endif
                @if ($canViewCompany)
                    <a href="{{ route('admin.companies.show', $application->company_id) }}" class="{{ $link }}">{{ __('dashboard.applications.view_company') }}</a>
                @endif
            </p>
        @endif
    </x-card>

    @if ($application->status === App\Enums\ApplicationStatus::Pending)
        <x-card :title="__('dashboard.applications.approve')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.applications.approve_help') }}</p>
            <x-button type="button" wire:click="approve" wire:loading.attr="disabled">{{ __('dashboard.applications.approve') }}</x-button>
        </x-card>
        <x-card :title="__('dashboard.applications.reject')">
            <form wire:submit="reject" class="space-y-4">
                <x-textarea name="reason" wire:model="reason" :label="__('dashboard.applications.reason')" :error="$errors->first('reason')" maxlength="500" required />
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.applications.reject_help') }}</p>
                <x-button danger wire:loading.attr="disabled">{{ __('dashboard.applications.reject') }}</x-button>
            </form>
        </x-card>
    @endif
</div>
