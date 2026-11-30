<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * SEO stap 1 (30/11/2026), zie Raaminzicht/wiki/vindbaarheid.md:
 *
 *  1. Productpagina's: titel in Google op het product, en de boventitel van de
 *     hero ("Zonwering op maat") als hoofdkop voor Google. De pagina ziet er
 *     hetzelfde uit; de sfeerzin blijft de grote titel.
 *  2. Blok "Waar we werken" (sectie-id `werkgebied`) vóór het offerteformulier.
 *  3. Premiepagina bijgewerkt met de regels van Mijn VerbouwPremie zoals ze op
 *     vlaanderen.be stonden op 30/11/2026 (inkomensgrenzen 2027).
 *  4. Roept de GemeentePaginasSeeder aan (lokale pagina's, als concept).
 *
 * Raakt enkel de genoemde velden aan en is idempotent: wat de klant intussen
 * elders op de pagina wijzigde blijft staan. Een pagina die niet bestaat wordt
 * overgeslagen.
 * Op productie na de deploy: `php artisan db:seed --class=SeoStap1Seeder --force`.
 */
class SeoStap1Seeder extends Seeder
{
    public const LOCAL_SLUG = 'ramen-en-deuren-heist-op-den-berg';

    /** slug => [titel in Google, boventitel (= hoofdkop), product (sleutel van GemeentePaginasSeeder, of het woord zelf)] */
    public const PRODUCTS = [
        'ramen-en-deuren' => ['Ramen en deuren op maat in pvc, aluminium en hout | Raaminzicht', 'Ramen en deuren op maat', 'ramen'],
        'zonwering' => ['Zonwering op maat: screens en rolluiken | Raaminzicht', 'Zonwering op maat', 'zonwering'],
        'verandas' => ["Veranda op maat laten plaatsen | Raaminzicht", "Veranda's op maat", 'veranda'],
        'poorten' => ['Garagepoorten en sectionaalpoorten op maat | Raaminzicht', 'Garagepoorten op maat', 'poorten'],
    ];

    public function run(): void
    {
        foreach (self::PRODUCTS as $slug => [$metaTitle, $eyebrow, $product]) {
            $this->updateProductPage($slug, $metaTitle, $eyebrow, $product);
        }

        $this->updatePremies();
        // De gemeentepagina's (concept), met Heist-op-den-Berg als eerste voorbeeld.
        $this->call(GemeentePaginasSeeder::class);
    }

    private function updateProductPage(string $slug, string $metaTitle, string $eyebrow, string $product): void
    {
        $page = Page::query()->where('slug', $slug)->with('sections')->first();

        if ($page === null) {
            return;
        }

        $page->update(['meta_title' => $metaTitle]);

        if ($hero = $page->sections->firstWhere('section_type', 'hero')) {
            $content = $hero->content;

            // Bij ramen en deuren is de grote titel al "Ramen en deuren op maat":
            // die blijft de hoofdkop, enkel de boventitel krijgt geen wijziging.
            if (trim((string) ($content['heading'] ?? '')) !== $eyebrow) {
                $content['eyebrow'] = $eyebrow;
                $content['eyebrow_as_heading'] = true;
            }

            if ($slug === 'zonwering' && isset($content['subtitle'])) {
                $content['subtitle'] = str_replace(
                    'Op maat van je ramen, geplaatst door ons eigen team.',
                    'Zonwering op maat van je ramen, geplaatst door ons eigen team.',
                    $content['subtitle'],
                );
            }

            $hero->update(['content' => $content]);
        }

        $this->insertWerkgebied($page, $product);
    }

    /** Blok "Waar we werken" net vóór het offerteformulier (of achteraan). */
    private function insertWerkgebied(Page $page, string $product): void
    {
        $exists = $page->sections->contains(fn ($s) => ($s->content['section_id'] ?? null) === 'werkgebied');

        if ($exists) {
            return;
        }

        $form = $page->sections->firstWhere('section_type', 'form');
        $position = $form?->position ?? ((int) $page->sections->max('position') + 1);

        $page->sections()->where('position', '>=', $position)->increment('position');

        $page->sections()->create([
            'section_type' => 'text',
            'position' => $position,
            'content' => [
                'eyebrow' => 'Werkgebied',
                'heading' => 'Waar we werken',
                'intro' => GemeentePaginasSeeder::werkgebiedIntro($product),
                'body' => null,
                'background' => 'light',
                'section_id' => 'werkgebied',
            ],
        ]);
    }

    private function updatePremies(): void
    {
        $page = Page::query()->where('slug', 'premies')->with('sections')->first();

        if ($page === null) {
            return;
        }

        $page->update([
            'meta_title' => 'Premies voor ramen en deuren in 2027 | Raaminzicht',
            'meta_description' => 'Welke premie krijg je in 2027 voor nieuwe ramen en deuren? De voorwaarden, bedragen en inkomensgrenzen van Mijn VerbouwPremie, helder uitgelegd.',
        ]);

        foreach ($page->sections as $section) {
            $content = $section->content;

            switch ($section->section_type) {
                case 'hero':
                    $content['eyebrow'] = 'Premies voor ramen en deuren';
                    $content['eyebrow_as_heading'] = true;
                    $content['subtitle'] = '<p>Voor nieuwe ramen en deuren kan je tot 50% van je factuur terugkrijgen. We zoeken graag mee uit waar jij recht op hebt.</p>';
                    $content['ctas'] = [
                        ['label' => 'Vraag je offerte', 'href' => '/offerte', 'variant' => 'secondary', 'link_type' => 'url'],
                    ];
                    break;

                case 'text_media':
                    $content['eyebrow'] = 'Stand van zaken';
                    $content['heading'] = 'Wie krijgt nog een premie voor ramen en deuren?';
                    $content['intro'] = '<p>De Vlaamse premie voor nieuwe ramen en deuren heet <strong>Mijn VerbouwPremie</strong>. Sinds 1 maart 2026 is ze er enkel nog voor eigenaars die zelf in de woning wonen en in <strong>inkomenscategorie 3 of 4</strong> vallen, de twee laagste van de vier.</p>'
                        .'<ul><li><p><strong>Categorie 4:</strong> 50% van je factuur terug, tot maximaal 5.250 euro.</p></li>'
                        .'<li><p><strong>Categorie 3:</strong> 35% van je factuur terug, tot maximaal 3.675 euro.</p></li></ul>'
                        .'<p><strong>Een voorbeeld:</strong> nieuwe ramen voor 9.000 euro (excl. btw) leveren in categorie 4 een premie van 4.500 euro op, in categorie 3 een premie van 3.150 euro.</p>'
                        .'<p>Val je buiten die categorieën? Dan is er geen Vlaamse premie meer voor ramen en deuren, maar het verlaagde btw-tarief van 6% blijft vaak wel gelden.</p>';
                    break;

                case 'cards':
                    foreach ($content['cards'] ?? [] as $i => $card) {
                        if (($card['title'] ?? '') === 'Mijn VerbouwPremie') {
                            $content['cards'][$i]['description'] = 'De Vlaamse premie voor nieuwe ramen en deuren: 35% of 50% van je factuur terug, als je inkomen binnen de grenzen valt.';
                        }
                    }
                    break;

                case 'faq':
                    $content['items'] = self::premieFaq();
                    break;
            }

            if ($content !== $section->content) {
                $section->update(['content' => $content]);
            }
        }
    }

    /** @return array<int, array{question: string, answer: string}> */
    private static function premieFaq(): array
    {
        $link = '<a href="https://www.vlaanderen.be/premies-voor-renovatie/mijn-verbouwpremie/mijn-verbouwpremie-voor-ramen-en-deuren" target="_blank" rel="noopener">Mijn VerbouwPremie voor ramen en deuren</a>';

        return [
            [
                'question' => 'Kom ik in aanmerking voor een premie?',
                'answer' => '<p>Voor '.$link.' moet je aan deze voorwaarden voldoen:</p>'
                    .'<ul><li><p>Je bent eigenaar van de woning en woont er zelf.</p></li>'
                    .'<li><p>Je valt in inkomenscategorie 3 of 4 (zie de volgende vraag).</p></li>'
                    .'<li><p>Je woning ligt in Vlaanderen en was vóór 1 januari 2006 aangesloten op het elektriciteitsnet.</p></li>'
                    .'<li><p>Het nieuwe glas isoleert goed genoeg (Ug-waarde van maximaal 1,0 W/m²K). Onze ramen voldoen daar standaard aan.</p></li>'
                    .'<li><p>De ramen worden geplaatst door een aannemer, die een attest invult. Dat bezorgen wij je.</p></li>'
                    .'<li><p>Bij nieuwe ramen moet je woning voldoende verlucht zijn. We bekijken bij de opmeting wat daarvoor nodig is.</p></li></ul>'
                    .'<p>Heb je naast je woning nog een andere woning of bouwgrond volledig in eigendom, dan kom je niet in aanmerking.</p>',
            ],
            [
                'question' => 'Wat zijn de inkomensgrenzen in 2027?',
                'answer' => '<p>Voor aanvragen in 2027 kijkt de overheid naar je laatste aanslagbiljet:</p>'
                    .'<ul><li><p><strong>Alleenstaande:</strong> categorie 4 tot 25.870 euro, categorie 3 tot 45.200 euro.</p></li>'
                    .'<li><p><strong>Koppel, of alleenstaande met één persoon ten laste:</strong> categorie 4 tot 38.790 euro, categorie 3 tot 63.260 euro.</p></li>'
                    .'<li><p>Per extra persoon ten laste komt er 4.620 euro bij.</p></li></ul>'
                    .'<p>Ligt je inkomen hoger, dan is er sinds 1 maart 2026 geen Vlaamse premie meer voor ramen en deuren.</p>',
            ],
            [
                'question' => 'Hoeveel premie kan ik krijgen?',
                'answer' => '<p>In categorie 4 krijg je 50% van je factuur terug (maximaal 5.250 euro), in categorie 3 is dat 35% (maximaal 3.675 euro).</p>'
                    .'<p>De factuur moet minstens 1.000 euro bedragen en telt mee tot 10.500 euro, telkens zonder btw. Laat je enkel het glas vervangen in bestaande ramen, dan is de premie 64 euro per vierkante meter glas.</p>'
                    .'<p>Bij je offerte rekenen we voor wat dat in jouw geval betekent.</p>',
            ],
            [
                'question' => 'Hoe en wanneer vraag ik de premie aan?',
                'answer' => '<p>Je vraagt de premie online aan bij '.$link.', nadat de werken klaar zijn en je de eindfactuur hebt. Je hebt daar twee jaar de tijd voor, te rekenen vanaf de factuurdatum.</p>'
                    .'<p>Je voegt de factuur en het attest van de aannemer toe. Wij bezorgen je beide documenten.</p>',
            ],
            [
                'question' => 'Vragen jullie de premie voor mij aan?',
                'answer' => '<p>De aanvraag dien je zelf in, want ze is gekoppeld aan je eID. Wij zorgen voor de juiste factuur en het ingevulde attest, en wijzen je stap voor stap de weg.</p>',
            ],
            [
                'question' => 'Geldt het verlaagde btw-tarief voor mij?',
                'answer' => '<p>Voor woningen ouder dan 10 jaar geldt meestal 6% btw op renovatie in plaats van 21%. Dat staat los van je inkomen. Voldoet je woning daaraan, dan passen we het meteen toe op je factuur.</p>',
            ],
            [
                'question' => 'Hoe actueel is deze informatie?',
                'answer' => '<p>Deze pagina volgt de regels zoals ze eind november 2026 op de website van de Vlaamse overheid stonden. Premies wijzigen geregeld; de officiële voorwaarden vind je altijd bij '.$link.'.</p>',
            ],
        ];
    }
}
