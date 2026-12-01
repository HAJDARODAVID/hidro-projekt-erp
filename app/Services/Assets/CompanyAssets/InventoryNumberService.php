<?php

namespace App\Services\Assets\CompanyAssets;

use Illuminate\Support\Str;
use App\Models\Assets\CompanyAsset;
use Illuminate\Support\Facades\Log;
use App\Services\Application\CustomizeService;
use App\Services\Application\CompanyProfileService;

/**
 * Class InventoryNumberService.
 * The automatic inventory number of a company asset, by the company's rules: one pattern per category in
 * customize/{company}/asset_inventory_numbers.json (see customize/README.md). A category the file leaves out,
 * or a company without the file, uses DEFAULT_RULES.
 *
 * Tokens of a pattern:
 *   {prefix}          the company code (CompanyProfileService::code(), e.g. HP)
 *   {plates}          vehicles only: the plates, letters and digits without diacritics (VŽ-482-TH => VZ482TH)
 *   {seq} / {seq:4}   the next running number of this pattern, zero-padded to 4 digits
 *
 * A number is never given twice: a number that exists already (e.g. two vehicles with the same plates)
 * gets -2, -3, ... The number is given once, when the asset is created; changing the plates later
 * doesn't change it (it is on the labels and in the books).
 *
 * Call it inside the transaction that saves the asset: the running number query locks its range.
 *
 * Usage: $numbers = InventoryNumberService::init();
 *        $numbers->next('vehicle', 'VŽ-482-TH');    // "HP-VZ482TH" (NULL without plates)
 *        $numbers->next('machinery');               // "HP-STR-0006"
 */
class InventoryNumberService
{
    /**The rules file: customize/{company}/asset_inventory_numbers.json */
    public const RULES_FILE = 'asset_inventory_numbers';

    /**Category => pattern, when the company doesn't set one. A new category (CompanyAsset::CATEGORIES) needs one here. */
    public const DEFAULT_RULES = [
        CompanyAsset::CATEGORY_VEHICLE   => '{prefix}-{plates}',
        CompanyAsset::CATEGORY_MACHINERY => '{prefix}-STR-{seq:4}',
        CompanyAsset::CATEGORY_EQUIPMENT => '{prefix}-OPR-{seq:4}',
        CompanyAsset::CATEGORY_SITE      => '{prefix}-GRD-{seq:4}',
        CompanyAsset::CATEGORY_IT        => '{prefix}-IT-{seq:4}',
    ];

    /**Length of the column company_assets.inventory_number */
    public const MAX_LENGTH = 50;

    /**Croatian letters of the plates => ASCII */
    private const DIACRITICS = ['Č' => 'C', 'Ć' => 'C', 'Đ' => 'D', 'Š' => 'S', 'Ž' => 'Z'];

    private string $company;

    private string $prefix;

    /** @var array category => pattern */
    private array $rules;

    /** @var string[] invalid parts of the rules file (ignored) */
    private array $warnings = [];

    private function __construct(?string $company)
    {
        $this->company = $company ?? CustomizeService::currentCompany();
        $this->prefix = CompanyProfileService::code($this->company);
        $this->rules = $this->loadRules(CustomizeService::get(self::RULES_FILE, $this->company) ?? []);
    }

    /**
     * @param string|null $company default: the active company
     * @return self
     */
    public static function init(?string $company = NULL): self
    {
        return new self($company);
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    /** @return array category => pattern */
    public function rules(): array
    {
        return $this->rules;
    }

    /** @return string[] */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * The next free inventory number of a category.
     *
     * @param string $category CompanyAsset::CATEGORY_*
     * @param string|null $plates the vehicle's plates, for the {plates} token
     * @return string|null NULL when the pattern needs plates and there are none
     * @throws \InvalidArgumentException unknown category
     * @throws \LengthException the number is longer than the column
     */
    public function next(string $category, ?string $plates = NULL): ?string
    {
        if (!isset($this->rules[$category])) throw new \InvalidArgumentException("Unknown asset category: $category");

        $pattern = $this->rules[$category];
        $platesCode = self::platesCode($plates);
        if (str_contains($pattern, '{plates}') && $platesCode === '') return NULL;
        $pattern = str_replace(['{prefix}', '{plates}'], [$this->prefix, $platesCode], $pattern);

        if (preg_match('/\{seq(?::(\d+))?\}/', $pattern, $match, PREG_OFFSET_CAPTURE)) {
            $before = substr($pattern, 0, $match[0][1]);
            $after = substr($pattern, $match[0][1] + strlen($match[0][0]));
            $digits = isset($match[1]) && $match[1][1] >= 0 ? (int) $match[1][0] : 1;

            $seq = $this->lastSequence($before, $after);
            do {
                $number = $before . str_pad((string) ++$seq, $digits, '0', STR_PAD_LEFT) . $after;
            } while ($this->exists($number));
        } else {
            $number = $pattern;
            for ($i = 2; $this->exists($number); $i++) $number = $pattern . '-' . $i;
        }

        if (mb_strlen($number) > self::MAX_LENGTH) throw new \LengthException("The inventory number $number is longer than " . self::MAX_LENGTH . ' characters, check the pattern of ' . $category);
        return $number;
    }

    /**
     * The plates as they are in an inventory number: upper case letters and digits, without diacritics.
     * "VŽ-482-TH", "vž 482 th" => "VZ482TH"
     */
    public static function platesCode(?string $plates): string
    {
        $plates = strtr(mb_strtoupper(trim((string) $plates)), self::DIACRITICS);
        return preg_replace('/[^A-Z0-9]/', '', Str::ascii($plates));
    }

    /**
     * Why a pattern can't be used, NULL when it is fine.
     *
     * @param string $category
     * @param mixed $pattern
     * @return string|null
     */
    public static function patternError(string $category, $pattern): ?string
    {
        if (!is_string($pattern) || trim($pattern) === '') return 'the pattern must be a text';

        preg_match_all('/\{([^{}]*)\}/', $pattern, $tokens);
        $seq = 0;
        foreach ($tokens[1] as $token) {
            if ($token === 'prefix') continue;
            if ($token === 'plates') {
                if ($category !== CompanyAsset::CATEGORY_VEHICLE) return '{plates} is only for vehicles';
                continue;
            }
            if (preg_match('/^seq(:([1-9]|10))?$/', $token)) {
                $seq++;
                continue;
            }
            return "unknown token {{$token}}";
        }
        if ($seq > 1) return '{seq} more than once';
        if ($seq === 0 && !in_array('plates', $tokens[1], TRUE)) return 'the pattern needs {seq} or {plates}, or every asset gets the same number';

        $literal = preg_replace('/\{[^{}]*\}/', '', $pattern);
        if (!preg_match('/^[A-Za-z0-9\-\/\._]*$/', $literal)) return 'only letters, digits and - / . _ besides the tokens';
        return NULL;
    }

    /**Default rules + the valid patterns of the company's file */
    private function loadRules(array $custom): array
    {
        $rules = self::DEFAULT_RULES;
        foreach ($custom as $category => $pattern) {
            if (!isset(self::DEFAULT_RULES[$category])) {
                $this->warnings[] = "unknown category \"$category\"";
                continue;
            }
            if ($error = self::patternError($category, $pattern)) {
                $this->warnings[] = "$category: $error (the default pattern is used)";
                continue;
            }
            $rules[$category] = $pattern;
        }

        if ($this->warnings) Log::warning('customize/' . $this->company . '/' . self::RULES_FILE . '.json: ' . implode('; ', $this->warnings));
        return $rules;
    }

    /**Highest running number given with this pattern (0 = none) */
    private function lastSequence(string $before, string $after): int
    {
        $regex = '/^' . preg_quote($before, '/') . '(\d+)' . preg_quote($after, '/') . '$/i';
        return (int) CompanyAsset::where('inventory_number', 'like', self::escapeLike($before) . '%' . self::escapeLike($after))
            ->lockForUpdate()
            ->pluck('inventory_number')
            ->map(fn ($number) => preg_match($regex, $number, $match) ? (int) $match[1] : 0)
            ->max();
    }

    private function exists(string $number): bool
    {
        return CompanyAsset::where('inventory_number', $number)->exists();
    }

    private static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
