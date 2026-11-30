<?php

namespace App\Livewire\Modules\Assets;

use Livewire\Attributes\Url;
use App\Livewire\LivewireController;
use App\Services\Assets\CompanyAssets\GetCompanyAssetsService;

/**
 * Assets -> index: the company assets register (all categories), with summary and filters.
 * EXAMPLE data for now, see GetCompanyAssetsService.
 */
class Index extends LivewireController
{
    /**Key of GetCompanyAssetsService::CATEGORIES, '' = all */
    #[Url('category')]
    public $category = '';

    /**Key of GetCompanyAssetsService::STATUSES, '' = all */
    #[Url('status')]
    public $status = '';

    #[Url('search')]
    public $search = '';

    /**
     * Category button: filter by it, or clear the filter when it is selected already.
     */
    public function setCategory(string $category): void
    {
        $this->category = $this->category === $category ? '' : $category;
    }

    public function resetFilters(): void
    {
        $this->reset('category', 'status', 'search');
    }

    public function render()
    {
        $service = GetCompanyAssetsService::init()
            ->filter($this->category, $this->status, $this->search)
            ->execute();

        /**Translated once here, not per row */
        $translate = fn (array $items) => array_map(fn ($item) => translator($item[0]), $items);

        return view('livewire.modules.assets.index', [
            'ok'             => $service->getResponseStatus(),
            'message'        => $service->getResponse()['message'],
            'assets'         => $service->getAssets(),
            'summary'        => $service->getSummary(),
            'categories'     => $service->getCategoryCounts(),
            'categoryLabels' => $translate(GetCompanyAssetsService::CATEGORIES),
            'categoryIcons'  => array_map(fn ($category) => $category[1], GetCompanyAssetsService::CATEGORIES),
            'statusLabels'   => $translate(GetCompanyAssetsService::STATUSES),
            'statusColors'   => array_map(fn ($status) => $status[1], GetCompanyAssetsService::STATUSES),
            'stateLabels'    => [
                'valid'     => translator('Valid'),
                'due-soon'  => translator('Due soon'),
                'expired'   => translator('Expired'),
                'no-expiry' => translator('No expiry'),
            ],
            'source'         => GetCompanyAssetsService::EXAMPLE_DATA_FILE,
        ]);
    }
}
