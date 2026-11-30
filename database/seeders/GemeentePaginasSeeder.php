<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Realisatie;
use App\Models\Redirect;
use Illuminate\Database\Seeder;
use Webgoeroe\Core\Http\Middleware\HandleRedirects;

/**
 * Lokale landingspagina's (gemeente × product), SEO stap 2 (30/11/2026), zie
 * Raaminzicht/wiki/vindbaarheid.md.
 *
 * De oude site had 4 × 219 bijna identieke gemeentepagina's; die brachten de
 * lokale zichtbaarheid maar waren doorway pages. Hier: een beperkte set, met per
 * gemeente een eigen tekst, de realisaties uit die gemeente en eigen vragen.
 *
 *  - De slug is bewust het oude adres (`/ramen-en-deuren-<gemeente>`,
 *    `/zonwering-<gemeente>`, `/verandabouw-<gemeente>`), zodat Google de draad
 *    weer oppikt.
 *  - Elke pagina wordt als **concept** aangemaakt. De pagina's in ONLINE gaan
 *    daarna online: gepubliceerd, plus een exacte redirect van de slug naar
 *    zichzelf, want anders vangt het patroon `/ramen-en-deuren-*` de URL af
 *    (een regel naar zichzelf telt niet als redirect en schakelt het patroon uit).
 *  - Een pagina die al bestaat blijft zoals ze is (de redacteur kan ze bewerkt
 *    hebben). Herhaalbaar; op productie na de deploy:
 *    `php artisan db:seed --class=GemeentePaginasSeeder --force`.
 */
class GemeentePaginasSeeder extends Seeder
{
    /**
     * Gemeenten: naam, plaatsnamen waaronder realisaties kunnen staan, hoe ver
     * de toonzaal is, een eigen alinea, en de sfeerzin voor de ramenpagina.
     */
    public const GEMEENTEN = [
        'heist-op-den-berg' => [
            'naam' => 'Heist-op-den-Berg',
            'plaatsen' => ['Heist-op-den-Berg', 'Booischot', 'Hallaar', 'Itegem', 'Wiekevorst', 'Schriek'],
            'werk' => 'Heist-op-den-Berg en Booischot',
            'toonzaal' => 'vlakbij',
            'kop' => 'Een schrijnwerker uit je eigen gemeente',
            'ramen_sfeer' => 'Je ramenspecialist om de hoek',
            'intro' => 'Raaminzicht is een familiaal schrijnwerkbedrijf uit Booischot, een deelgemeente van Heist-op-den-Berg. Of je nu in het centrum, Hallaar, Itegem, Wiekevorst, Schriek, Grootlo of Zonderschot woont: we zijn snel bij je en kennen de woningen in de buurt.',
            'deelgemeenten' => 'Heist-op-den-Berg en alle deelgemeenten',
        ],
        'booischot' => [
            'naam' => 'Booischot',
            'plaatsen' => ['Booischot'],
            'werk' => 'Booischot',
            'toonzaal' => 'in je eigen dorp',
            'kop' => 'Je buren van de Liersesteenweg',
            'ramen_sfeer' => 'Ramen en deuren uit je eigen dorp',
            'intro' => 'Booischot is onze thuis: de toonzaal van Raaminzicht staat aan de Liersesteenweg 42. Je hoeft dus niet ver te rijden om pvc, aluminium en hout naast elkaar te zien, en wij staan in een paar minuten bij je voor de opmeting, ook in Pijpelheide.',
            'deelgemeenten' => 'heel Booischot, Pijpelheide inbegrepen',
        ],
        'hulshout' => [
            'naam' => 'Hulshout',
            'plaatsen' => ['Hulshout', 'Houtvenne', 'Westmeerbeek'],
            'werk' => 'Hulshout en Westmeerbeek',
            'toonzaal' => 'op enkele minuten rijden',
            'kop' => 'Een schrijnwerker uit de buurgemeente',
            'ramen_sfeer' => 'Je ramenspecialist uit de buurgemeente',
            'intro' => 'Hulshout grenst aan Booischot, waar onze toonzaal staat. In Hulshout, Houtvenne en Westmeerbeek zijn we dus zo ter plaatse, voor een opmeting, de plaatsing of een vraag achteraf. We werkten er al voor gezinnen en voor bedrijven.',
            'deelgemeenten' => 'Hulshout, Houtvenne en Westmeerbeek',
        ],
        'begijnendijk' => [
            'naam' => 'Begijnendijk',
            'plaatsen' => ['Begijnendijk', 'Betekom'],
            'werk' => 'Begijnendijk',
            'toonzaal' => 'op een tiental minuten rijden',
            'kop' => 'Net over de provinciegrens, toch vlakbij',
            'ramen_sfeer' => 'Warmer en stiller wonen, vakkundig geplaatst',
            'intro' => 'Begijnendijk ligt in Vlaams-Brabant, onze toonzaal in Booischot net over de provinciegrens. Voor ons maakt die grens geen verschil: in Begijnendijk en Betekom komen we even vlot opmeten en plaatsen als in ons eigen dorp.',
            'deelgemeenten' => 'Begijnendijk en Betekom',
        ],
        'tremelo' => [
            'naam' => 'Tremelo',
            'plaatsen' => ['Tremelo', 'Baal'],
            'werk' => 'Tremelo',
            'toonzaal' => 'op een kwartiertje rijden',
            'kop' => 'Een vast team voor Tremelo en Baal',
            'ramen_sfeer' => 'Nieuwe ramen, geplaatst door een vast team',
            'intro' => 'Vanuit Booischot zijn we in een kwartiertje in Tremelo of Baal. Je krijgt bij ons geen wisselende onderaannemers: hetzelfde eigen team dat je ramen opmeet, komt ze ook plaatsen en afwerken.',
            'deelgemeenten' => 'Tremelo en Baal',
        ],
        'aarschot' => [
            'naam' => 'Aarschot',
            'plaatsen' => ['Aarschot', 'Gelrode', 'Langdorp', 'Rillaar', 'Wolfsdonk'],
            'werk' => 'Aarschot',
            'toonzaal' => 'op een kwartiertje rijden',
            'kop' => 'Van nieuwbouw tot renovatie in Aarschot',
            'ramen_sfeer' => 'Ramen en deuren die bij je woning passen',
            'intro' => 'In Aarschot plaatsten we al ramen en deuren in nieuwbouwwoningen en vervingen we schrijnwerk mét nieuwe rolluiken. Of je nu in het centrum, Gelrode, Langdorp, Rillaar of Wolfsdonk woont: onze toonzaal in Booischot ligt op een kwartiertje rijden.',
            'deelgemeenten' => 'Aarschot, Gelrode, Langdorp, Rillaar en Wolfsdonk',
            // Eigen kop en alinea voor de verandapagina (de standaard gaat over ramen).
            'veranda' => [
                'kop' => 'Een veranda in Aarschot, op maat van je tuin',
                'intro' => 'In Aarschot kennen ze ons van ramen, deuren en rolluiken. Een veranda of terrasoverkapping bouwen we met hetzelfde eigen team. Of je nu in het centrum, Gelrode, Langdorp, Rillaar of Wolfsdonk woont: we komen bij je thuis kijken wat er op jouw terras mogelijk is.',
            ],
        ],
        'westerlo' => [
            'naam' => 'Westerlo',
            'plaatsen' => ['Westerlo', 'Tongerlo', 'Oevel', 'Zoerle-Parwijs', 'Voortkapel', 'Heultje', 'Oosterwijk'],
            'werk' => 'Westerlo',
            'toonzaal' => 'op een twintigtal minuten rijden',
            'kop' => 'Vakwerk voor woningen in Westerlo',
            'ramen_sfeer' => 'Vakwerk in ramen en deuren, dicht bij huis',
            'intro' => 'Van Tongerlo en Oevel tot Zoerle-Parwijs, Voortkapel, Heultje en Oosterwijk: in heel Westerlo komen we bij je thuis opmeten. We voorzagen er al een villa van nieuwe ramen, deuren en zonwering, in één project en met één aanspreekpunt.',
            'deelgemeenten' => 'Westerlo, Tongerlo, Oevel, Zoerle-Parwijs, Voortkapel, Heultje en Oosterwijk',
        ],
        'herentals' => [
            'naam' => 'Herentals',
            'plaatsen' => ['Herentals', 'Noorderwijk', 'Morkhoven'],
            'werk' => 'Herentals',
            'toonzaal' => 'op een klein halfuur rijden',
            'kop' => 'Renoveren in Herentals, zonder zorgen',
            'ramen_sfeer' => 'Je woning warmer, stiller en veiliger',
            'intro' => 'In Herentals, Noorderwijk en Morkhoven staan heel wat woningen waar nieuwe ramen meteen het verschil maken in comfort en energieverbruik. We renoveerden er al een volledige woning: oude ramen eruit, nieuwe erin, netjes afgewerkt binnen en buiten.',
            'deelgemeenten' => 'Herentals, Noorderwijk en Morkhoven',
        ],
        'olen' => [
            'naam' => 'Olen',
            'plaatsen' => ['Olen', 'Sint-Jozef-Olen', 'Onze-Lieve-Vrouw-Olen'],
            'werk' => 'Olen',
            'toonzaal' => 'op een klein halfuur rijden',
            'kop' => 'Ramen vervangen in Olen',
            'ramen_sfeer' => 'Oude ramen eruit, comfort erin',
            'intro' => 'Wie in Olen ramen wil vervangen, zoekt meestal twee dingen: een nette renovatie zonder breekwerk dat uit de hand loopt, en een eerlijk advies over pvc of aluminium. Dat is precies wat we doen, in Olen-Centrum, Sint-Jozef-Olen en Onze-Lieve-Vrouw-Olen.',
            'deelgemeenten' => 'Olen-Centrum, Sint-Jozef-Olen en Onze-Lieve-Vrouw-Olen',
        ],
    ];

    /** Boventitel van het lokale tekstblok; daaraan herkent de seeder zijn eigen pagina's. */
    public const KENMERK = 'Dicht bij huis';

    /** Welke gemeenten per product een pagina krijgen. */
    public const PAGINAS = [
        'ramen' => ['heist-op-den-berg', 'booischot', 'hulshout', 'begijnendijk', 'tremelo', 'aarschot', 'westerlo', 'herentals', 'olen'],
        'zonwering' => ['heist-op-den-berg', 'westerlo', 'hulshout'],
        'veranda' => ['heist-op-den-berg', 'aarschot'],
    ];

    /**
     * Pagina's die online staan (beslissing Pieter, 30/11/2026): enkel waar eigen
     * projecten uit de gemeente op staan. De rest blijft concept tot er een
     * project of klantreactie uit die gemeente is.
     */
    public const ONLINE = [
        'ramen' => ['heist-op-den-berg', 'booischot', 'hulshout', 'aarschot', 'westerlo', 'herentals'],
        'zonwering' => ['westerlo', 'hulshout'],
        'veranda' => ['heist-op-den-berg'],
    ];

    /** Gemeenten in de zin van het blok "Waar we werken", in volgorde. */
    private const WERKGEBIED = ['Heist-op-den-Berg', 'Hulshout', 'Begijnendijk', 'Tremelo', 'Aarschot', 'Putte', 'Berlaar', 'Westerlo', 'Herentals', 'Olen'];

    /**
     * Tekst van het blok "Waar we werken" op een productpagina. Gemeenten met
     * een gepubliceerde gemeentepagina voor dat product worden een link.
     *
     * @param  array<int, string>  $published  gepubliceerde slugs
     */
    public static function werkgebiedIntro(string $productKey, array $published = []): string
    {
        // Een product zonder gemeentepagina's (poorten): het woord zelf, geen links.
        $p = self::producten()[$productKey] ?? null;
        $woord = $p['werkgebied'] ?? $productKey;
        $namen = array_column(self::GEMEENTEN, 'naam');
        $keys = array_combine($namen, array_keys(self::GEMEENTEN));

        $link = function (string $naam) use ($productKey, $keys, $published, $p): string {
            $slug = $p !== null && isset($keys[$naam]) ? self::slug($productKey, $keys[$naam]) : null;

            return $slug !== null && in_array($slug, $published, true)
                ? '<a href="/'.$slug.'">'.$naam.'</a>'
                : $naam;
        };

        $lijst = array_map($link, self::WERKGEBIED);
        $laatste = array_pop($lijst);

        return '<p>Onze toonzaal staat in '.$link('Booischot').' (Heist-op-den-Berg). Van daaruit plaatsen we '.$woord
            .' in '.implode(', ', $lijst).' en '.$laatste.'.</p>'
            .'<p>Woon je verder weg? Geen probleem: we plaatsen in heel België, van Mechelen en Retie tot Knokke-Heist. '
            .'<a href="tel:0469792240">Bel 0469 79 22 40</a> en we bekijken het samen.</p>';
    }

    /** @return array<string, array<string, mixed>> */
    public static function producten(): array
    {
        return [
            'ramen' => [
                'prefix' => 'ramen-en-deuren',
                'bron' => 'ramen-en-deuren',
                'categorie' => 'Ramen en deuren',
                'label' => 'Ramen en deuren',
                'klein' => 'ramen en deuren',
                'werkgebied' => 'ramen en deuren',
                'sfeer' => null, // per gemeente
                'subtitle' => 'We komen gratis bij je thuis opmeten en ons eigen team plaatst je ramen en deuren in pvc, aluminium of hout.',
                'meta' => 'Nieuwe ramen en deuren in :naam? Raaminzicht uit Booischot plaatst pvc, aluminium en hout op maat. Gratis opmeting, toonzaal :toonzaal.',
                'cards_kop' => 'Ramen en deuren voor elke woning in :naam',
                'cards' => [
                    ['hammer', 'Ramen vervangen bij renovatie', 'Oude ramen eruit, nieuwe erin, met een nette afwerking binnen en buiten. Meestal in enkele dagen geplaatst.'],
                    ['house', 'Ramen en deuren voor nieuwbouw', 'Van plan tot plaatsing stemmen we af met je architect en aannemer, zodat alles op tijd dicht is.'],
                    ['door-open', 'Voordeuren en schuiframen', 'Een voordeur die past bij je gevel, of een schuifraam dat de tuin binnenhaalt. Op maat, in pvc, aluminium of hout.'],
                ],
                'faq' => [
                    ['Krijg ik een premie voor nieuwe ramen?', '<p>Dat hangt af van je inkomen. Eigenaars die zelf in hun woning wonen en binnen de inkomensgrenzen vallen, krijgen 35% of 50% van hun factuur terug. Alle voorwaarden staan op onze pagina over <a href="/premies">premies voor ramen en deuren</a>.</p>'],
                    ['Welk materiaal kies ik best: pvc, aluminium of hout?', '<p>Pvc is voordelig en onderhoudsvriendelijk, aluminium heeft slanke profielen en een strakke look, hout geeft warmte en karakter. In de toonzaal zie je ze naast elkaar en overlopen we wat bij je woning en budget past.</p>'],
                ],
                'toonzaal_vraag' => 'Waar kan ik jullie ramen en deuren bekijken?',
            ],
            'zonwering' => [
                'prefix' => 'zonwering',
                'bron' => 'zonwering',
                'categorie' => 'Zonwering',
                'label' => 'Zonwering',
                'klein' => 'zonwering',
                'werkgebied' => 'zonwering',
                'sfeer' => 'Koel binnen, ook bij volle zon',
                'subtitle' => 'Screens, zonneschermen en rolluiken op maat van je ramen. We komen gratis bij je thuis opmeten en ons eigen team plaatst alles.',
                'meta' => 'Zonwering in :naam? Raaminzicht plaatst screens, zonneschermen en rolluiken op maat. Gratis opmeting aan huis, toonzaal :toonzaal.',
                'cards_kop' => 'Zonwering voor elke gevel in :naam',
                'cards' => [
                    ['blinds', 'Screens', 'Strak doek voor het raam dat de warmte buiten houdt, terwijl je gewoon naar buiten blijft kijken.'],
                    ['sun', 'Zonneschermen en uitvalschermen', 'Schaduw op je terras of voor je raam, manueel of met een motor en afstandsbediening.'],
                    ['layout-panel-top', 'Rolluiken', 'Volledig verduisteren, extra isoleren en een veiliger gevoel. Ook op bestaande ramen te plaatsen.'],
                ],
                'faq' => [
                    ['Wat is het verschil tussen screens en rolluiken?', '<p>Screens filteren het licht en houden het zicht naar buiten, terwijl rolluiken volledig kunnen verduisteren en extra isoleren. We bekijken bij je thuis wat per raam het beste werkt.</p>'],
                    ['Kan zonwering op mijn bestaande ramen geplaatst worden?', '<p>Ja. We meten ter plaatse op en stemmen de zonwering af op je bestaande schrijnwerk. Veel systemen kunnen ook gemotoriseerd worden.</p>'],
                ],
                'toonzaal_vraag' => 'Waar kan ik jullie zonwering bekijken?',
            ],
            'veranda' => [
                'prefix' => 'verandabouw',
                'bron' => 'verandas',
                'categorie' => "Veranda's en overkappingen",
                'label' => "Veranda's",
                'klein' => "veranda's en terrasoverkappingen",
                'werkgebied' => "veranda's",
                'sfeer' => 'Je veranda, een tweede woonkamer',
                'subtitle' => 'Een lichte leefruimte waar je het hele jaar van geniet, of een terrasoverkapping op maat. Ontworpen en geplaatst door ons eigen team.',
                'meta' => 'Een veranda of terrasoverkapping in :naam? Raaminzicht ontwerpt en plaatst op maat, in aluminium of pvc. Gratis opmeting, toonzaal :toonzaal.',
                'cards_kop' => "Veranda's en overkappingen in :naam",
                'cards' => [
                    ['sofa', 'Veranda als extra leefruimte', 'Geen kille serre, maar een volwaardige kamer: goed geïsoleerd, warm in de winter en koel in de zomer.'],
                    ['umbrella', 'Terrasoverkapping', 'Langer buiten zitten, ook als het weer omslaat. Deels open of volledig gesloten.'],
                    ['ruler', 'Volledig op maat', 'Modern, landelijk of klassiek, in aluminium of pvc. We tekenen de veranda op maat van je woning en je tuin.'],
                ],
                'faq' => [
                    ['Heb ik een vergunning nodig voor een veranda?', '<p>Vaak wel. Dat hangt af van de grootte en de plaats op je perceel. We bekijken samen wat in jouw situatie nodig is en adviseren je over de aanvraag bij de gemeente.</p>'],
                    ['Kan ik mijn veranda het hele jaar gebruiken?', '<p>Ja. Met goed geïsoleerde profielen en beglazing, en zonwering waar nodig, is je veranda zomer en winter comfortabel.</p>'],
                ],
                'toonzaal_vraag' => "Waar kan ik voorbeelden van jullie veranda's zien?",
            ],
        ];
    }

    public static function slug(string $product, string $gemeente): string
    {
        return self::producten()[$product]['prefix'].'-'.$gemeente;
    }

    /** @return array<int, string> Alle slugs die deze seeder beheert. */
    public static function slugs(): array
    {
        $slugs = [];

        foreach (self::PAGINAS as $product => $gemeenten) {
            foreach ($gemeenten as $gemeente) {
                $slugs[] = self::slug($product, $gemeente);
            }
        }

        return $slugs;
    }

    public function run(): void
    {
        foreach (self::PAGINAS as $product => $gemeenten) {
            foreach ($gemeenten as $gemeente) {
                $this->createPage($product, $gemeente);
            }
        }

        $this->publish();
    }

    /**
     * Zet de pagina's uit ONLINE online: gepubliceerd, het patroon van de oude
     * site uitgeschakeld voor dat adres, en een link vanuit "Waar we werken".
     * Een pagina zonder eigen projecten uit de gemeente blijft concept.
     */
    private function publish(): void
    {
        foreach (self::ONLINE as $product => $gemeenten) {
            foreach ($gemeenten as $gemeente) {
                $slug = self::slug($product, $gemeente);
                $page = Page::query()->where('slug', $slug)->with('sections')->first();
                $gallery = $page?->sections->firstWhere('section_type', 'gallery');

                if ($page === null) {
                    continue;
                }

                // Staat er op dit adres al een pagina die niet van deze seeder
                // komt (bv. een concept van de SEO-bot), dan blijft die van de
                // redacteur: niet publiceren. Op 30/11/2026 gingen zo twee
                // ongekeurde botconcepten kort online.
                $eigen = $page->sections->contains(fn ($s) => $s->section_type === 'text_media'
                    && ($s->content['eyebrow'] ?? null) === self::KENMERK);

                if (! $eigen) {
                    $this->command?->warn("{$slug}: bestaande pagina van iemand anders, niet aangeraakt.");

                    continue;
                }

                if ($gallery !== null && ($gallery->content['realisatie_selection'] ?? null) !== 'pick') {
                    $this->command?->warn("{$slug}: geen eigen projecten uit de gemeente, blijft concept.");

                    continue;
                }

                $page->update(['published' => true]);

                // Een regel naar zichzelf telt niet als redirect, maar wint als
                // exacte regel wel van het patroon `/ramen-en-deuren-*`.
                Redirect::query()->updateOrCreate(['from' => '/'.$slug], ['to' => '/'.$slug, 'status_code' => 301]);
            }
        }

        HandleRedirects::flushCache();

        $published = Page::query()->whereIn('slug', self::slugs())->where('published', true)->pluck('slug')->all();

        foreach (self::producten() as $key => $p) {
            $section = Page::query()->where('slug', $p['bron'])->with('sections')->first()
                ?->sections->first(fn ($s) => ($s->content['section_id'] ?? null) === 'werkgebied');

            // Enkel als de tekst nog die van de seeder is; een bewerkte tekst blijft staan.
            if ($section === null || strip_tags((string) ($section->content['intro'] ?? '')) !== strip_tags(self::werkgebiedIntro($key))) {
                continue;
            }

            $section->update(['content' => [...$section->content, 'intro' => self::werkgebiedIntro($key, $published)]]);
        }
    }

    private function createPage(string $productKey, string $gemeenteKey): void
    {
        $slug = self::slug($productKey, $gemeenteKey);

        if (Page::query()->where('slug', $slug)->exists()) {
            return;
        }

        $p = self::producten()[$productKey];
        $g = self::GEMEENTEN[$gemeenteKey];
        $naam = $g['naam'];
        // Een product kan per gemeente een eigen kop en alinea hebben.
        $kop = $g[$productKey]['kop'] ?? $g['kop'];
        $intro = $g[$productKey]['intro'] ?? $g['intro'];
        $fill = fn (string $text): string => strtr($text, [':naam' => $naam, ':toonzaal' => $g['toonzaal']]);

        $source = Page::query()->where('slug', $p['bron'])->with('sections')->first();
        $copy = fn (string $type): array => $source?->sections->firstWhere('section_type', $type)?->content ?? [];

        // Realisaties uit de gemeente zelf; de eerste foto wordt de hero.
        $local = Realisatie::query()->published()->ordered()
            ->whereIn('location', $g['plaatsen'])
            ->whereHas('categories', fn ($q) => $q->where('name', $p['categorie']))
            ->get();

        $heroImage = $local->first()?->photoList()[0] ?? null;

        $page = Page::create([
            'title' => $p['label'].' '.$naam,
            'slug' => $slug,
            'published' => false,
            'meta_title' => $p['label'].' in '.$naam.' | Raaminzicht',
            'meta_description' => $fill($p['meta']),
        ]);

        $toonzaalZin = $gemeenteKey === 'booischot'
            ? 'Onze toonzaal staat in je eigen dorp, op de Liersesteenweg.'
            : 'Onze toonzaal staat in Booischot, '.($g['toonzaal'] === 'vlakbij' ? 'op de Liersesteenweg' : $g['toonzaal']).'.';

        $sections = [
            ['hero', [
                'eyebrow' => $p['label'].' in '.$naam,
                'eyebrow_as_heading' => true,
                'heading' => $p['sfeer'] ?? $g['ramen_sfeer'],
                'subtitle' => '<p>'.$toonzaalZin.' '.$p['subtitle'].'</p>',
                'height' => 'compact',
                'image' => $heroImage
                    ? ['src' => $heroImage['src'], 'alt' => $heroImage['alt'], 'position' => 'center 50%']
                    : ($copy('hero')['image'] ?? []),
                'ctas' => [
                    ['label' => 'Vraag je offerte', 'href' => '#offerte', 'variant' => 'secondary', 'link_type' => 'url'],
                    ['label' => 'Bekijk realisaties', 'href' => '#realisaties', 'variant' => 'ghost', 'link_type' => 'url'],
                ],
                'highlights' => ['Toonzaal in Booischot', 'Gratis opmeting aan huis', 'Eigen plaatsingsteam'],
                'section_id' => null,
            ]],
            ['text_media', [
                'eyebrow' => self::KENMERK,
                'heading' => $kop,
                'intro' => '<p>'.$intro.'</p>'
                    .'<p>Dat merk je in de praktijk:</p>'
                    .'<ul><li><p><strong>Eén vast aanspreekpunt</strong> van de opmeting tot de plaatsing, geen callcenter.</p></li>'
                    .'<li><p><strong>Een toonzaal '.$g['toonzaal'].'</strong>, waar je de materialen en afwerkingen zelf ziet en voelt.</p></li>'
                    .'<li><p><strong>Service na de plaatsing</strong>: is er iets, dan staan we er snel.</p></li></ul>',
                'media' => $copy('text_media')['media'] ?? [],
                'media_type' => 'image',
                'media_side' => 'right',
                'background' => 'white',
                'ctas' => [],
                'section_id' => null,
            ]],
            ['cards', [
                'eyebrow' => 'Wat we voor je doen',
                'heading' => $fill($p['cards_kop']),
                'intro' => '<p></p>',
                'columns' => 3,
                'background' => 'light',
                'section_id' => null,
                'max_visible' => null,
                'cards' => array_map(fn (array $c): array => [
                    'icon' => $c[0], 'title' => $c[1], 'description' => $c[2], 'media_type' => 'icon',
                    'page_id' => null, 'features' => [], 'subtitle' => null, 'cta_label' => null, 'link_type' => null,
                ], $p['cards']),
            ]],
            ['gallery', [
                'eyebrow' => 'Realisaties',
                // Niets uit de gemeente? Dan het werk uit de buurt, zonder te doen
                // alsof het uit deze gemeente komt.
                'heading' => $local->isNotEmpty() ? 'Ons werk in '.$g['werk'] : 'Ons werk in de buurt',
                'intro' => '<p></p>',
                'source' => 'realisaties',
                'columns' => 3,
                'background' => 'white',
                'section_id' => 'realisaties',
                'realisatie_selection' => $local->isNotEmpty() ? 'pick' : 'all',
                'realisatie_ids' => $local->modelKeys(),
                'realisatie_categories' => $copy('gallery')['realisatie_categories'] ?? [],
                'realisatie_limit' => $local->isNotEmpty() ? null : 6,
            ]],
            ['reviews', $copy('reviews')],
            ['faq', [
                'eyebrow' => 'Goed om te weten',
                'heading' => 'Veelgestelde vragen',
                'intro' => '<p></p>',
                'background' => 'white',
                'section_id' => null,
                'items' => [
                    [
                        'question' => 'Komen jullie gratis opmeten in '.$naam.'?',
                        'answer' => '<p>Ja. We komen gratis bij je thuis opmeten, in '.$g['deelgemeenten'].'. Binnen twee werkdagen na je aanvraag nemen we contact op om een moment af te spreken.</p>',
                    ],
                    [
                        'question' => $p['toonzaal_vraag'],
                        'answer' => '<p>In onze toonzaal aan de Liersesteenweg 42 in Booischot'.($gemeenteKey === 'booischot' || $g['toonzaal'] === 'vlakbij' ? '' : ', '.$g['toonzaal'].' vanuit '.$naam).'. Je bent welkom op afspraak, zodat we alle tijd voor je hebben. <a href="/afspraak">Plan je bezoek online</a>.</p>',
                    ],
                    ...array_map(fn (array $q): array => ['question' => $q[0], 'answer' => $q[1]], $p['faq']),
                ],
            ]],
            // Lichte achtergrond: het formulier volgt hier op de (witte) FAQ.
            ['form', $copy('form') === [] ? [] : [...$copy('form'), 'background' => 'light']],
            ['cta', $copy('cta')],
        ];

        $position = 0;
        foreach ($sections as [$type, $content]) {
            if ($content === []) {
                continue;
            }

            $page->sections()->create(['section_type' => $type, 'position' => $position++, 'content' => $content]);
        }
    }
}
