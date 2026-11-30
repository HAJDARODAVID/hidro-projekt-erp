<div class="px-3">
    <div class="d-flex justify-content-end mb-2">
        @if ($canCreate)
            <button type="button" class="btn btn-success btn-sm shadow no-border-radius" data-trigger="global-modal" data-component="create-vehicle" data-params='@json([])'>
                <i class="bi bi-plus-lg"></i> {{ translator('New vehicle') }}
            </button>
        @else
            <div title="{{ translator('You are not allowed to create vehicles!') }}">
                <x-ui.btn type="suc.sm" icon="plus-lg" text="{{ translator('New vehicle') }}" :disabled=TRUE />
            </div>
        @endif
    </div>
    @livewire('modules.assets.components.vehicles-table')
</div>
