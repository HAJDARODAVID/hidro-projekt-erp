<?php

namespace App\Services\Assets\Vehicles;

use App\Services\BaseService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use App\Models\Assets\Vehicles\CompanyVehicle;

/**
 * Class UpdateVehicleAvatarService.
 * Saves a new picture of a company vehicle into public/images/assets/cars (CompanyVehicle::AVATAR_FOLDER),
 * the folder the old fleet screen uses too. The old picture file is kept.
 *
 * Usage: (new UpdateVehicleAvatarService($vehicleId))->upload($uploadedFile)
 */
class UpdateVehicleAvatarService extends BaseService
{
    /**Max picture size in KB */
    public const MAX_KB = 5120;

    /** @var CompanyVehicle|null */
    private $vehicle;

    public function __construct(int $vehicleId)
    {
        $this->vehicle = CompanyVehicle::find($vehicleId);
    }

    /**
     * Rules of the picture, also used by the Livewire component for the live validation.
     */
    public static function rules(): array
    {
        return ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::MAX_KB];
    }

    /**
     * @param UploadedFile $file Livewire's TemporaryUploadedFile is one too
     * @return self data: ['avatar' => file name]
     */
    public function upload(UploadedFile $file): self
    {
        if ($this->vehicle === NULL) return $this->setErrorMessage(translator('Vehicle not found!'));

        $validator = Validator::make(['picture' => $file], ['picture' => self::rules()], [], ['picture' => translator('Picture')]);
        if ($validator->fails()) return $this->setErrorMessage($validator->errors()->first('picture'));

        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $fileName = time() . '-' . $this->vehicle->id . '.' . $extension;
        $folder = public_path(CompanyVehicle::AVATAR_FOLDER);

        try {
            File::ensureDirectoryExists($folder);
            /**copy, not move: a Livewire upload is not an HTTP upload of this request (move_uploaded_file refuses it) */
            if (!File::copy($file->getRealPath(), $folder . DIRECTORY_SEPARATOR . $fileName)) {
                return $this->setErrorMessage(translator('The picture could not be saved!'));
            }
            $this->vehicle->update(['avatar' => $fileName]);
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage(translator('Picture saved!'), ['avatar' => $fileName]);
    }
}
