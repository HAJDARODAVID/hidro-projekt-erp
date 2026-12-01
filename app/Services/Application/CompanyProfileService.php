<?php

namespace App\Services\Application;

/**
 * Class CompanyProfileService.
 * The data of the active company that the app needs (today: its short code).
 *
 * There is no companies table yet: the profile is customize/{company}/company.json (see CustomizeService,
 * customize/README.md). When the companies table comes, only this class changes (read the active company's row);
 * everything else asks this class, e.g. InventoryNumberService for the prefix of the inventory numbers.
 *
 * Usage: CompanyProfileService::code();   // "HP"
 */
class CompanyProfileService
{
    /**Max length of the company code */
    public const CODE_MAX_LENGTH = 10;

    /**
     * Short code of the company: letters and digits, upper case, e.g. "HP".
     * "code" of company.json; without it the initials of the company folder name (hidro-projekt => HP).
     *
     * @param string|null $company default: the active company
     * @return string
     */
    public static function code(?string $company = NULL): string
    {
        $company = $company ?? CustomizeService::currentCompany();
        $code = self::clean((string) (CustomizeService::get('company', $company)['code'] ?? ''));
        return $code !== '' ? $code : self::clean(implode('', array_map(
            fn ($word) => $word[0],
            preg_split('/[-_]+/', $company, -1, PREG_SPLIT_NO_EMPTY)
        )));
    }

    /**Only letters and digits, upper case, max CODE_MAX_LENGTH */
    private static function clean(string $code): string
    {
        return substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code)), 0, self::CODE_MAX_LENGTH);
    }
}
