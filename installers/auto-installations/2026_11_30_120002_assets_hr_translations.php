<?php

/**
 * One-time installation: the Croatian translations of the assets remaster (Assets module, vehicles, company assets register).
 *
 * Only fills texts that have no translation yet on this environment (translations made here are kept),
 * missing texts are created. Runs once; after that the translations are maintained per environment in
 * App control center - Translator (translations are not synced on deploy).
 */
return new class {
    private const LANG = 'hr';

    private const TRANSLATIONS = <<<'TRANSLATIONS'
{
    "A super admin can remove them all at once.": "Super administrator ih može ukloniti sve odjednom.",
    "A vehicle in use has these plates already!": "Vozilo u uporabi već ima ove registracijske oznake!",
    "Add picture": "Dodaj sliku",
    "All categories": "Sve kategorije",
    "All statuses": "Svi statusi",
    "Asset": "Sredstvo",
    "Assets": "Imovina",
    "Assets: company assets register": "Imovina: registar imovine",
    "Assets: vehicle info": "Imovina: info vozila",
    "Assets: vehicles": "Imovina: vozila",
    "Assigned to": "Zaduženje",
    "Back in use": "Vrati u uporabu",
    "Book value": "Knjigovodstvena vrijednost",
    "Brand": "Marka",
    "Calibration": "Umjeravanje",
    "Category": "Kategorija",
    "Change picture": "Promijeni sliku",
    "Construction machinery": "Građevinski strojevi",
    "Current mileage": "Trenutna kilometraža",
    "Date of production": "Datum proizvodnje",
    "Decommission": "Stavi van uporabe",
    "Delete all the example assets": "Obrisati sve ogledne stavke",
    "Decommission the vehicle": "Staviti vozilo van uporabe",
    "Decommission vehicle": "Stavljanje vozila van uporabe",
    "Decommissioned": "Van uporabe",
    "Distance (km)": "Prijeđeno (km)",
    "Driven this year": "Prijeđeno ove godine",
    "End (km)": "Kraj (km)",
    "End lower than start, a value missing or more than": "Završna manja od početne, nedostaje vrijednost ili više od",
    "Entries": "Unosi",
    "Example": "Primjer",
    "Example assets in the register": "Ogledne stavke u registru",
    "Example data": "Ogledni podaci",
    "Example data removed": "Ogledni podaci uklonjeni",
    "In service": "Na servisu",
    "In storage": "Na skladištu",
    "In use": "U uporabi",
    "Inspections": "Pregledi",
    "Inventory nr": "Inventarni br.",
    "It can no longer be picked in the workday diary. The mileage log is kept.": "Više se neće moći odabrati u dnevniku rada. Evidencija kilometraže ostaje sačuvana.",
    "IT equipment": "IT oprema",
    "last mileage entry": "zadnji unos kilometraže",
    "Last service at (km)": "Zadnji servis (km)",
    "Location": "Lokacija",
    "marked": "označene",
    "Mileage (km)": "Kilometraža (km)",
    "Mileage log": "Evidencija kilometraže",
    "Model": "Model",
    "New vehicle": "Novo vozilo",
    "Next inspection": "Sljedeći pregled",
    "Next service at": "Sljedeći servis na",
    "Only a super admin can remove the example data!": "Samo super administrator može ukloniti ogledne podatke!",
    "No assets found.": "Nema pronađene imovine.",
    "No mileage entries yet.": "Još nema unosa kilometraže.",
    "No vehicle selected!": "Nije odabrano vozilo!",
    "No vehicles found.": "Nema pronađenih vozila.",
    "Picture": "Slika",
    "Picture saved!": "Slika spremljena!",
    "Plates": "Registracijske oznake",
    "Purchase & service": "Nabava i servis",
    "Purchase price": "Nabavna cijena",
    "Purchase value": "Nabavna vrijednost",
    "Put the vehicle back in use": "Vratiti vozilo u uporabu",
    "Registration": "Registracija",
    "Real assets and the vehicles are not touched. This can not be undone.": "Stvarna imovina i vozila ostaju netaknuti. Ovo se ne može poništiti.",
    "Registration valid until": "Registriran do",
    "Remove example data": "Ukloni ogledne podatke",
    "Reset filters": "Poništi filtere",
    "Safety inspection": "Atest",
    "Save picture": "Spremi sliku",
    "Search inventory nr, name, serial nr, plates, location, person": "Pretraži inventarni br., naziv, serijski br., registraciju, lokaciju, osobu",
    "Service": "Servis",
    "Service every (km)": "Servis svakih (km)",
    "Set the last service and the service interval.": "Unesite zadnji servis i interval servisa.",
    "Show decommissioned": "Prikaži van uporabe",
    "Show more": "Prikaži više",
    "Site equipment": "Gradilišna oprema",
    "Start (km)": "Početak (km)",
    "straight-line depreciation": "linearna amortizacija",
    "Suspicious entries": "Sumnjivi unosi",
    "Suspicious entry": "Sumnjiv unos",
    "The company assets could not be read": "Imovinu tvrtke nije moguće učitati",
    "The picture could not be saved!": "Sliku nije moguće spremiti!",
    "The picture is added in Vehicle info after the vehicle is created.": "Slika se dodaje u Info vozila nakon što se vozilo kreira.",
    "Tools & equipment": "Alati i oprema",
    "Uploading...": "Učitavanje...",
    "Vehicle back in use": "Vozilo vraćeno u uporabu",
    "Vehicle created!": "Vozilo kreirano!",
    "Vehicle decommissioned": "Vozilo stavljeno van uporabe",
    "Vehicle info": "Info vozila",
    "Vehicle info saved!": "Podaci vozila spremljeni!",
    "Vehicle not found!": "Vozilo nije pronađeno!",
    "Vehicles": "Vozila",
    "You are not allowed to change the vehicle info!": "Nemate dozvolu mijenjati podatke vozila!",
    "You are not allowed to change the vehicle status!": "Nemate dozvolu mijenjati status vozila!",
    "You are not allowed to create vehicles!": "Nemate dozvolu kreirati vozila!"
}
TRANSLATIONS;

    public function getType(): string
    {
        return 'app_translations_initial';
    }

    public function getData(): array
    {
        return ['lang' => self::LANG, 'translations' => count($this->translations())];
    }

    public function handle(): void
    {
        $stats = \App\Services\Application\AppTranslationsService::import(self::LANG, $this->translations(), TRUE);
        \Illuminate\Support\Facades\Log::info('Assets ' . self::LANG . ' translations: ' . json_encode($stats));
    }

    private function translations(): array
    {
        return json_decode(self::TRANSLATIONS, TRUE, 512, JSON_THROW_ON_ERROR);
    }
};
