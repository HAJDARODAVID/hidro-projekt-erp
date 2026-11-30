<?php

namespace App\Livewire\Modules\Assets;

use Livewire\Attributes\Url;
use App\Models\Assets\CompanyAsset;
use App\Livewire\LivewireController;
use App\Services\Application\Acl\AclService;
use App\Services\Assets\CompanyAssets\GetCompanyAssetsService;
use App\Services\Assets\CompanyAssets\RemoveExampleAssetsService;

/**
 * Assets -> index: the company assets register (company_assets, all categories), with summary and filters.
 *
 * Example assets are marked; a super admin removes all of them with the kill switch ("Remove example data",
 * RemoveExampleAssetsService). The same is possible with `php artisan assets:remove-example-data`.
 */
class Index extends LivewireController
{
    /**Key of CompanyAsset::CATEGORIES, '' = all */
    #[Url('category')]
    public $category = '';

    /**Key of CompanyAsset::STATUSES, '' = all */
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

    /**
     * Kill switch: delete all the example assets. Super admins only (checked here, not only on the button).
     */
    public function removeExampleData()
    {
        $this->closeModal();
        if (!AclService::current()->isSuperAdmin()) return $this->showException(translator('Only a super admin can remove the example data!'));

        $service = RemoveExampleAssetsService::init()->execute();
        if (!$service->getResponseStatus()) return $this->showException($service->getResponse()['message']);

        $this->notifyMe($service->getResponse()['message']);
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
            'exampleCount'   => $service->getExampleCount(),
            'canRemoveExample' => AclService::current()->isSuperAdmin(),
            'categoryLabels' => $translate(CompanyAsset::CATEGORIES),
            'categoryIcons'  => array_map(fn ($category) => $category[1], CompanyAsset::CATEGORIES),
            'statusLabels'   => $translate(CompanyAsset::STATUSES),
            'statusColors'   => array_map(fn ($status) => $status[1], CompanyAsset::STATUSES),
            'stateLabels'    => [
                'valid'     => translator('Valid'),
                'due-soon'  => translator('Due soon'),
                'expired'   => translator('Expired'),
                'no-expiry' => translator('No expiry'),
            ],
        ]);
    }
}
