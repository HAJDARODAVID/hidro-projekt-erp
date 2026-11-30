<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CompanyCarsModel;
use Jenssegers\Agent\Facades\Agent;
use App\Services\HidroProjekt\ASSETS\CompanyCarService;
use App\Services\Assets\CompanyAssets\LinkVehiclesToAssetsService;

class AssetsController extends Controller
{
    //**Define the module name */
    protected $module = 'assets';

    public function moduleConfig()
    {
        $this->setMainTitle(translator('Assets'))
            ->setTabLinks()->specialIndexIcon('box-seam');
    }

    /**
     * Get the main assets module: the company assets register (company_assets, every category).
     * Includes the example assets until the kill switch removes them, see RemoveExampleAssetsService.
     */
    public function index()
    {
        return $this->setMainTitle(translator('Assets: company assets register'))
            ->module();
    }

    /**
     * Module for the company vehicles (fleet).
     * Table of all the vehicles with the registration, mileage and service status.
     */
    public function getVehiclesModule()
    {
        return $this->setMainTitle(translator('Assets: vehicles'))
            ->module('vehicles');
    }

    /**
     * Module for the individual vehicle info.
     * Display all the information of a vehicle, the mileage log, and enable editing.
     */
    public function getVehicleInfo()
    {
        return $this->setMainTitle(translator('Assets: vehicle info'))
            ->module('vehicle-info');
    }

    /*
    |--------------------------------------------------------------------------
    | Legacy (v2) fleet routes: /assets/fleet...
    |--------------------------------------------------------------------------
    |
    | Still used by the "Imovina -> Vozni park" menu link (hp_companyCars).
    | Replaced by getVehiclesModule() and getVehicleInfo(); remove them together with the
    | old routes once the menu points to the new module.
    |
    */

    /** @deprecated use getVehiclesModule() */
    public function companyCars()
    {
        return view('hidro-projekt.ASSETS.companyCars');
    }

    /** @deprecated use the "create-vehicle" global modal (CreateVehicleModal) */
    public function addCompanyCars(Request $request)
    {
        $request->validate([
            'car_plates' => 'required',
            'brand' => 'required',
            'model' => 'required',
            'valid_to' => 'required',
        ]);
        $car = CompanyCarsModel::create($request->all());
        /**Every vehicle is a company asset too (register) */
        LinkVehiclesToAssetsService::init()->execute([$car->id]);
        return redirect()->route('hp_companyCars')->with('success', 'Vozilo uspješno dodano!');
    }

    /** @deprecated use getVehicleInfo() */
    public function showCompanyCar($plates)
    {
        $isPhone = Agent::isPhone();
        $carInfo = CompanyCarsModel::where('car_plates', $plates)->where('active', TRUE)->first();
        return view('hidro-projekt.ASSETS.showCompanyCar', [
            'carInfo' => $carInfo,
            'isPhone' => $isPhone,
        ]);
    }

    /** @deprecated use the picture upload in Vehicle info -> Basic info (VehicleBasicInfo) */
    public function uploadCarAvatarImage(Request $request)
    {
        foreach (['carAvatarFolder', 'carAvatarCamera'] as $input) {
            if (!$request->hasFile($input)) continue;
            $fileName = time() . '-' . $request->plates . '.' . $request->file($input)->getClientOriginalExtension();
            $request->file($input)->move(public_path('images/assets/cars/'), $fileName);
            CompanyCarsModel::where('id', $request->carId)->update([
                'avatar' => $fileName
            ]);
            return redirect()->route('hp_showCompanyCar', $request->plates);
        }
        return redirect()->route('hp_showCompanyCar', $request->plates);
    }

    /** @deprecated use ChangeVehicleStatusService */
    public function deactivateCar($id)
    {
        (new CompanyCarService)->updateCompanyCar($id, [
            'active' => -1,
        ]);
        return redirect()->route('hp_companyCars')->with('success', 'Vozilo uspješno maknuto!');
    }
}
