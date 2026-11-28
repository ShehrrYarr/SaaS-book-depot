<?php

namespace Database\Seeders;

/**
 * Drawn pictures (SVG) for the demo catalog's made-up items, so the demo
 * till looks like a real shop's: textbook covers in their publisher's
 * colours with a subject motif, copies, registers, pens, pencils, markers,
 * art and lab things, bags and bottles, uniforms, paper and cards.
 * 400 × 300, the till card's shape. Items that come in colours get one
 * drawing per colour (variant()).
 *
 * Code only: uploaded pictures are always redrawn as WebP (ProductImages),
 * never stored as SVG.
 */
final class DemoPictures
{
    private const SERIF = "Georgia, 'Times New Roman', serif";

    private const SANS = 'Arial, Helvetica, sans-serif';

    private const INKS = ['Blue' => '#1d4ed8', 'Black' => '#1f2937', 'Red' => '#dc2626'];

    private const SHEETS = ['White' => '#ffffff', 'Pink' => '#f9a8c9', 'Yellow' => '#fde68a', 'Sky blue' => '#93c5fd'];

    /** Colours of the items sold in colours, by option value. */
    private const COLOURS = [
        'Roshan ball pen' => self::INKS,
        'Gel pen' => ['Blue' => '#2563eb', 'Black' => '#111827'],
        'Permanent marker' => self::INKS,
        'Highlighter' => ['Yellow' => '#facc15', 'Green' => '#4ade80', 'Pink' => '#f472b6', 'Orange' => '#fb923c'],
        'Chart paper' => self::SHEETS,
        'School bag' => ['Navy' => '#1e3a8a', 'Red' => '#b91c1c', 'Black' => '#262b33'],
        'Water bottle (750 ml)' => ['Blue' => '#2563eb', 'Pink' => '#ec4899', 'Green' => '#16a34a'],
        'Lunch box' => ['Blue' => '#3b82f6', 'Pink' => '#f472b6'],
        'Document bag (zip)' => ['Blue' => '#2563eb', 'Pink' => '#ec4899', 'Clear' => '#94a3b8'],
    ];

    /** The item's picture, or null when there's no drawing for it. */
    public static function product(string $name): ?string
    {
        $draw = self::drawings()[$name] ?? null;

        return $draw ? $draw() : null;
    }

    /** A variant's own picture (a pen, a bag… in its colour), or null to use the item's. */
    public static function variant(string $product, string $option): ?string
    {
        $colour = self::COLOURS[$product][$option] ?? null;
        if ($colour === null) {
            return null;
        }

        return match ($product) {
            'Roshan ball pen', 'Gel pen' => self::frame('#eef2f7', '#dfe6ee', self::pen($colour, -24, 0, 0)),
            'Permanent marker' => self::frame('#eef2f7', '#dfe6ee', self::marker($colour, -24, 0, 0)),
            'Highlighter' => self::frame('#f4f4f6', '#e4e5ea', self::highlighter($colour, -20, 0, 0)),
            'Chart paper' => self::sheets([$colour]),
            'School bag' => self::bag($colour),
            'Water bottle (750 ml)' => self::bottle($colour),
            'Lunch box' => self::lunchBox($colour),
            'Document bag (zip)' => self::documentBag($colour),
            default => null,
        };
    }

    /** @return array<string, \Closure(): string> */
    private static function drawings(): array
    {
        $english = fn (string $grade) => self::textbook(['Crescent', 'English', 'Reader'], 'CRESCENT PRESS', '#1f3a68', '#f2b33d', self::crescent(), $grade);
        $maths = fn (string $grade) => self::textbook(['Lyceum', 'Mathematics'], 'LYCEUM PUBLISHERS', '#a8322a', '#ffd166', self::sums(), $grade);
        $urdu = fn (string $grade) => self::textbook(['Indus', 'Urdu Kitab'], 'INDUS BOOKS', '#1e6b4f', '#f4d35e', self::urdu(), $grade);
        $science = fn (string $grade) => self::textbook(['Bright', 'Science'], 'BRIGHT MINDS', '#4a3b8c', '#6ee7b7', self::atom(), $grade);

        return [
            // Textbooks
            'Crescent English Reader 4' => fn () => $english('4'),
            'Crescent English Reader 5' => fn () => $english('5'),
            'Crescent English Reader 6' => fn () => $english('6'),
            'Lyceum Mathematics 4' => fn () => $maths('4'),
            'Lyceum Mathematics 5' => fn () => $maths('5'),
            'Lyceum Mathematics 6' => fn () => $maths('6'),
            'Indus Urdu Kitab 4' => fn () => $urdu('4'),
            'Indus Urdu Kitab 5' => fn () => $urdu('5'),
            'Indus Urdu Kitab 6' => fn () => $urdu('6'),
            'Bright Science 4' => fn () => $science('4'),
            'Bright Science 5' => fn () => $science('5'),
            'Bright Science 6' => fn () => $science('6'),
            'Crescent English Grammar 5' => fn () => self::textbook(['Crescent', 'English', 'Grammar'], 'CRESCENT PRESS', '#0f5c6e', '#fbbf24', self::letters('#fbbf24'), '5'),
            'Horizon Social Studies 5' => fn () => self::textbook(['Horizon', 'Social', 'Studies'], 'HORIZON BOOKS', '#9a4a12', '#fde68a', self::globe('#86efac'), '5'),
            'Noor Islamiat 5' => fn () => self::textbook(['Noor', 'Islamiat'], 'NOOR PUBLICATIONS', '#14532d', '#facc15', self::pattern('#facc15'), '5'),
            'Byte Computer Studies 5' => fn () => self::textbook(['Byte', 'Computer', 'Studies'], 'BYTE PRESS', '#1e293b', '#38bdf8', self::monitor('#38bdf8'), '5'),
            'Bright General Knowledge 5' => fn () => self::textbook(['Bright', 'General', 'Knowledge'], 'BRIGHT MINDS', '#7c2d12', '#fcd34d', self::bulb('#fcd34d'), '5'),
            'Horizon Pakistan Studies 9' => fn () => self::textbook(['Horizon', 'Pakistan', 'Studies'], 'HORIZON BOOKS', '#166534', '#ffffff', self::crescentStar('#166534'), '9'),
            'Lyceum Physics 9' => fn () => self::textbook(['Lyceum', 'Physics'], 'LYCEUM PUBLISHERS', '#1d4ed8', '#f87171', self::magnet('#f87171'), '9'),
            'Lyceum Chemistry 9' => fn () => self::textbook(['Lyceum', 'Chemistry'], 'LYCEUM PUBLISHERS', '#6b21a8', '#5eead4', self::flask('#5eead4'), '9'),
            'Lyceum Biology 9' => fn () => self::textbook(['Lyceum', 'Biology'], 'LYCEUM PUBLISHERS', '#0f766e', '#a3e635', self::leaf('#a3e635'), '9'),
            'Crescent Junior Dictionary' => fn () => self::textbook(['Junior', 'Dictionary'], 'CRESCENT PRESS', '#7f1d1d', '#fbbf24', self::az('#fbbf24'), null),
            'Horizon Student Atlas' => fn () => self::textbook(['Student', 'Atlas'], 'HORIZON BOOKS', '#0c4a6e', '#fde68a', self::globe('#4ade80'), null),

            // Copies, registers and diaries
            'Register 200 pages (A4)' => fn () => self::register(),
            'Exercise book 80 pages' => fn () => self::copy('#2563eb', ['Exercise', 'Book'], '80 PAGES'),
            'Exercise book 120 pages' => fn () => self::copy('#15803d', ['Exercise', 'Book'], '120 PAGES'),
            'Four-line English copy' => fn () => self::copy('#db2777', ['English', 'Copy'], 'FOUR LINE'),
            'Urdu khushkhati copy' => fn () => self::copy('#b45309', ['Urdu', 'Copy'], 'KHUSHKHATI'),
            'Drawing copy (A4)' => fn () => self::copy('#ea580c', ['Drawing', 'Copy'], 'A4 · PLAIN'),
            'Graph copy (A4)' => fn () => self::copy('#0d9488', ['Graph', 'Copy'], 'A4 · 1 MM'),
            'Biology practical notebook' => fn () => self::copy('#7c3aed', ['Practical', 'Notebook'], 'BIOLOGY'),
            'School diary 2026' => fn () => self::copy('#881337', ['School', 'Diary'], '2026'),

            // Pens and pencils
            'Roshan ball pen' => fn () => self::frame('#eef2f7', '#dfe6ee',
                self::pen(self::INKS['Red'], -32, 0, -38).self::pen(self::INKS['Black'], -24, 0, 0).self::pen(self::INKS['Blue'], -16, 0, 38)),
            'Gel pen' => fn () => self::frame('#eef2f7', '#dfe6ee', self::pen('#111827', -28, 0, -22).self::pen('#2563eb', -18, 0, 22)),
            'HB pencil' => fn () => self::frame('#f6f1e7', '#ebe3d3',
                self::pencil('#facc15', -30, 0, -36).self::pencil('#facc15', -22, 0, 0).self::pencil('#facc15', -14, 0, 36)),
            'Colour pencils (12)' => fn () => self::colourBox('#1e3a8a', '12 Colour Pencils', false),
            'Wax crayons (16)' => fn () => self::colourBox('#15803d', '16 Wax Crayons', true),
            'Permanent marker' => fn () => self::frame('#eef2f7', '#dfe6ee',
                self::marker(self::INKS['Red'], -32, 0, -40).self::marker(self::INKS['Blue'], -24, 0, 0).self::marker(self::INKS['Black'], -16, 0, 40)),
            'Highlighter' => fn () => self::frame('#f4f4f6', '#e4e5ea',
                self::highlighter('#f472b6', -26, 0, -48).self::highlighter('#4ade80', -20, 0, -16).self::highlighter('#facc15', -14, 0, 16).self::highlighter('#fb923c', -8, 0, 48)),
            'Eraser (white)' => fn () => self::eraser(),
            'Sharpener (metal)' => fn () => self::sharpener(),

            // Geometry, art and lab
            'Geometry box (standard)' => fn () => self::geometryBox(),
            'Ruler 30 cm' => fn () => self::ruler(),
            'Glue stick' => fn () => self::glueStick(),
            'Scissors (child safe)' => fn () => self::scissors(),
            'Calculator (basic)' => fn () => self::calculator(),
            'Watercolour paint set (12)' => fn () => self::paintSet(),
            'Poster colours (6 jars)' => fn () => self::posterColours(),
            'Sketchbook (A4)' => fn () => self::sketchbook(),
            'Paint brush set (6)' => fn () => self::brushes(),

            // Files and office
            'Stapler (No. 10)' => fn () => self::stapler(),
            'Clip file (A4)' => fn () => self::clipFile(),
            'Document bag (zip)' => fn () => self::documentBag(self::COLOURS['Document bag (zip)']['Blue']),

            // Bags and bottles
            'School bag' => fn () => self::bag(self::COLOURS['School bag']['Navy']),
            'Water bottle (750 ml)' => fn () => self::bottle(self::COLOURS['Water bottle (750 ml)']['Blue']),
            'Lunch box' => fn () => self::lunchBox(self::COLOURS['Lunch box']['Pink']),

            // Uniforms
            'School shirt (white)' => fn () => self::shirt(),
            'School trousers (grey)' => fn () => self::trousers(),
            'School sweater (navy)' => fn () => self::sweater(),
            'School tie' => fn () => self::tie(),
            'School socks (white)' => fn () => self::socks(),

            // Paper, cards and services
            'Chart paper' => fn () => self::sheets(array_values(self::SHEETS)),
            'Colour paper packet' => fn () => self::sheets(['#ef4444', '#f59e0b', '#facc15', '#22c55e', '#3b82f6', '#a855f7']),
            'A4 printing paper 70 gsm' => fn () => self::ream(),
            'Flash cards (A–Z)' => fn () => self::flashCards(),
            'Book covering (per book)' => fn () => self::covering(),
        ];
    }

    private static function frame(string $top, string $bottom, string $body): string
    {
        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300" width="800" height="600">
            <defs>
            <linearGradient id="bg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{$top}"/><stop offset="1" stop-color="{$bottom}"/></linearGradient>
            <radialGradient id="shade"><stop offset="0" stop-color="#000" stop-opacity=".25"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient>
            </defs>
            <rect width="400" height="300" fill="url(#bg)"/>
            {$body}
            </svg>
            SVG;
    }

    /**
     * A book cover: title, a subject motif, the class in a badge (none for a
     * dictionary or atlas) and the publisher.
     *
     * @param  list<string>  $title
     */
    private static function textbook(array $title, string $publisher, string $cover, string $accent, string $motif, ?string $grade): string
    {
        // Long words get a smaller size so they stay on the cover.
        $size = min(21, intdiv(196, max(array_map('mb_strlen', $title))));
        $lines = '';
        foreach ($title as $i => $line) {
            $y = 86 + $i * ($size + 3);
            $lines .= "<text x=\"150\" y=\"{$y}\" font-family=\"".self::SERIF."\" font-size=\"{$size}\" font-weight=\"700\" fill=\"#fff\">{$line}</text>";
        }
        $serif = self::SERIF;
        $sans = self::SANS;
        $badge = $grade === null ? '' : "<circle cx=\"238\" cy=\"212\" r=\"21\" fill=\"{$accent}\"/>"
            ."<text x=\"238\" y=\"222\" text-anchor=\"middle\" font-family=\"{$serif}\" font-size=\"27\" font-weight=\"700\" fill=\"{$cover}\">{$grade}</text>";

        return self::frame('#f6f1e7', '#ebe3d3', <<<SVG
            <ellipse cx="206" cy="270" rx="100" ry="11" fill="url(#shade)"/>
            <rect x="133" y="40" width="146" height="224" rx="4" fill="#f4efe4" stroke="#d9cfbd"/>
            <rect x="124" y="34" width="148" height="226" rx="5" fill="{$cover}"/>
            <rect x="124" y="34" width="15" height="226" rx="4" fill="#000" opacity=".2"/>
            <rect x="139" y="34" width="2" height="226" fill="#fff" opacity=".18"/>
            <rect x="150" y="54" width="60" height="4" rx="2" fill="{$accent}"/>
            {$lines}
            {$motif}
            {$badge}
            <text x="150" y="246" font-family="{$sans}" font-size="8.5" letter-spacing="1.4" fill="#fff" opacity=".85">{$publisher}</text>
            SVG);
    }

    private static function crescent(): string
    {
        return '<circle cx="175" cy="170" r="24" fill="#f2b33d"/><circle cx="185" cy="164" r="21" fill="#1f3a68"/>'
            .'<circle cx="214" cy="150" r="2.5" fill="#fff"/><circle cx="226" cy="172" r="1.8" fill="#fff"/><circle cx="206" cy="186" r="1.5" fill="#fff"/>';
    }

    private static function sums(): string
    {
        $sans = self::SANS;

        return '<g stroke="#fff" stroke-opacity=".18">'
            .implode('', array_map(fn ($x) => "<line x1=\"{$x}\" y1=\"134\" x2=\"{$x}\" y2=\"194\"/>", range(150, 260, 12)))
            .implode('', array_map(fn ($y) => "<line x1=\"150\" y1=\"{$y}\" x2=\"262\" y2=\"{$y}\"/>", range(134, 194, 12)))
            .'</g>'
            ."<text x=\"156\" y=\"160\" font-family=\"{$sans}\" font-size=\"22\" font-weight=\"700\" fill=\"#ffd166\">+ −</text>"
            ."<text x=\"156\" y=\"188\" font-family=\"{$sans}\" font-size=\"22\" font-weight=\"700\" fill=\"#fff\">× ÷</text>";
    }

    private static function urdu(): string
    {
        return '<text x="205" y="180" text-anchor="middle" direction="rtl" font-family="\'Noto Nastaliq Urdu\', \'Jameel Noori Nastaleeq\', \'Urdu Typesetting\', Tahoma, Arial, sans-serif" font-size="40" fill="#f4d35e">اردو</text>';
    }

    private static function atom(): string
    {
        return '<g fill="none" stroke="#6ee7b7" stroke-width="2.5">'
            .'<ellipse cx="190" cy="166" rx="34" ry="12"/>'
            .'<ellipse cx="190" cy="166" rx="34" ry="12" transform="rotate(60 190 166)"/>'
            .'<ellipse cx="190" cy="166" rx="34" ry="12" transform="rotate(120 190 166)"/>'
            .'</g><circle cx="190" cy="166" r="6" fill="#fff"/>';
    }

    private static function register(): string
    {
        $serif = self::SERIF;
        $sans = self::SANS;
        $stitches = implode('', array_map(fn ($y) => "<rect x=\"134\" y=\"{$y}\" width=\"6\" height=\"2\" fill=\"#e8d5b0\" opacity=\".8\"/>", range(46, 250, 12)));

        return self::frame('#f3efe8', '#e5ddd0', <<<SVG
            <ellipse cx="204" cy="270" rx="104" ry="11" fill="url(#shade)"/>
            <rect x="122" y="40" width="160" height="226" rx="3" fill="#fbf8f1" stroke="#d6cbb6"/>
            <rect x="118" y="34" width="160" height="226" rx="4" fill="#b07a3c"/>
            <rect x="118" y="34" width="30" height="226" rx="3" fill="#5b3a1a"/>
            {$stitches}
            <rect x="164" y="84" width="96" height="70" rx="5" fill="#fffaf0" stroke="#5b3a1a" stroke-width="1.5"/>
            <line x1="172" y1="124" x2="252" y2="124" stroke="#c9b48e"/>
            <line x1="172" y1="140" x2="252" y2="140" stroke="#c9b48e"/>
            <text x="212" y="112" text-anchor="middle" font-family="{$serif}" font-size="16" font-weight="700" fill="#5b3a1a">Register</text>
            <text x="212" y="226" text-anchor="middle" font-family="{$sans}" font-size="11" font-weight="700" fill="#fff" opacity=".9">200 PAGES · A4</text>
            SVG);
    }

    private static function shirt(): string
    {
        return self::frame('#e6f1fa', '#cfe2f2', <<<'SVG'
            <ellipse cx="200" cy="272" rx="110" ry="10" fill="url(#shade)"/>
            <path d="M160 58 L118 72 L74 118 L104 150 L130 128 L130 262 L270 262 L270 128 L296 150 L326 118 L282 72 L240 58 Q200 84 160 58 Z" fill="#fff" stroke="#b7c5d3" stroke-width="2" stroke-linejoin="round"/>
            <path d="M160 58 L184 104 L200 76 Z M240 58 L216 104 L200 76 Z" fill="#f5f8fb" stroke="#b7c5d3" stroke-width="2" stroke-linejoin="round"/>
            <line x1="200" y1="80" x2="200" y2="262" stroke="#c7d3df" stroke-width="2"/>
            <g fill="#c7d3df"><circle cx="207" cy="120" r="3"/><circle cx="207" cy="154" r="3"/><circle cx="207" cy="188" r="3"/><circle cx="207" cy="222" r="3"/></g>
            <rect x="226" y="132" width="30" height="32" rx="3" fill="none" stroke="#c7d3df" stroke-width="2"/>
            <path d="M104 150 L130 128 M296 150 L270 128" stroke="#b7c5d3" stroke-width="2"/>
            SVG);
    }

    /** A ball pen: clear body, ink tube and cap in the ink's colour. */
    private static function pen(string $ink, int $angle, int $dx, int $dy): string
    {
        return <<<SVG
            <g transform="translate({$dx} {$dy}) rotate({$angle} 200 150)">
            <ellipse cx="200" cy="176" rx="120" ry="7" fill="url(#shade)"/>
            <path d="M62 150 L86 142 L86 158 Z" fill="#9aa3ad"/>
            <circle cx="61" cy="150" r="2.5" fill="{$ink}"/>
            <rect x="86" y="140" width="190" height="20" rx="6" fill="#f4f7fa" stroke="#c2cad3" stroke-width="1.5"/>
            <rect x="92" y="148" width="176" height="4" rx="2" fill="{$ink}" opacity=".85"/>
            <rect x="250" y="137" width="88" height="26" rx="8" fill="{$ink}"/>
            <rect x="266" y="128" width="70" height="7" rx="3.5" fill="{$ink}"/>
            <rect x="266" y="128" width="70" height="7" rx="3.5" fill="#fff" opacity=".25"/>
            <rect x="254" y="141" width="80" height="5" rx="2.5" fill="#fff" opacity=".22"/>
            </g>
            SVG;
    }

    /** @param  list<string>  $colours  one sheet per colour, fanned */
    private static function sheets(array $colours): string
    {
        $body = '<ellipse cx="200" cy="268" rx="120" ry="10" fill="url(#shade)"/>';
        $count = count($colours);
        foreach ($colours as $i => $colour) {
            $angle = $count === 1 ? -4 : -14 + $i * (28 / max(1, $count - 1));
            $body .= "<g transform=\"rotate({$angle} 200 260)\">"
                ."<path d=\"M120 46 L280 46 L280 222 L252 256 L120 256 Z\" fill=\"{$colour}\" stroke=\"#c9ced6\" stroke-width=\"1.5\" stroke-linejoin=\"round\"/>"
                .'<path d="M280 222 L252 256 L256 226 Z" fill="#000" opacity=".12"/>'
                ."<path d=\"M280 222 L252 256 L256 226 Z\" fill=\"{$colour}\" stroke=\"#c9ced6\" stroke-width=\"1.5\" stroke-linejoin=\"round\" transform=\"translate(-2 -2)\"/>"
                .'</g>';
        }

        return self::frame('#f4f4f6', '#e4e5ea', $body);
    }

    private static function ream(): string
    {
        $sans = self::SANS;

        return self::frame('#eef1f6', '#dde3ec', <<<SVG
            <ellipse cx="200" cy="262" rx="130" ry="12" fill="url(#shade)"/>
            <path d="M96 118 L196 84 L310 104 L210 140 Z" fill="#f8fafc" stroke="#c3cbd6" stroke-width="1.5" stroke-linejoin="round"/>
            <path d="M96 118 L210 140 L210 246 L96 222 Z" fill="#ffffff" stroke="#c3cbd6" stroke-width="1.5" stroke-linejoin="round"/>
            <path d="M210 140 L310 104 L310 208 L210 246 Z" fill="#e9eef5" stroke="#c3cbd6" stroke-width="1.5" stroke-linejoin="round"/>
            <path d="M96 156 L210 178 L210 206 L96 184 Z" fill="#1e40af"/>
            <path d="M210 178 L310 142 L310 170 L210 206 Z" fill="#1b3a9c"/>
            <text x="112" y="150" font-family="{$sans}" font-size="26" font-weight="700" fill="#1e40af" transform="rotate(11 112 150)">A4</text>
            <text x="112" y="186" font-family="{$sans}" font-size="10" font-weight="700" fill="#fff" letter-spacing="1" transform="rotate(11 112 186)">70 GSM · 500 SHEETS</text>
            <text x="112" y="216" font-family="{$sans}" font-size="9" fill="#64748b" letter-spacing="1.2" transform="rotate(11 112 216)">NOOR PAPER</text>
            SVG);
    }

    private static function geometryBox(): string
    {
        $serif = self::SERIF;
        $ticks = implode('', array_map(fn ($x) => '<line x1="'.$x.'" y1="96" x2="'.$x.'" y2="'.($x % 20 === 0 ? 108 : 103).'" stroke="#1e3a8a" stroke-width="1.2"/>', range(100, 300, 10)));

        return self::frame('#eef3fb', '#dce6f5', <<<SVG
            <defs><linearGradient id="tin" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2f6bd8"/><stop offset="1" stop-color="#1e3a8a"/></linearGradient></defs>
            <ellipse cx="200" cy="252" rx="138" ry="12" fill="url(#shade)"/>
            <rect x="74" y="80" width="252" height="164" rx="14" fill="#1a2f6b"/>
            <rect x="70" y="74" width="260" height="164" rx="14" fill="url(#tin)"/>
            <rect x="92" y="92" width="216" height="22" rx="3" fill="#fde68a"/>
            {$ticks}
            <path d="M136 210 A64 64 0 0 1 264 210 Z" fill="none" stroke="#fff" stroke-width="2.5"/>
            <g stroke="#fff" stroke-width="1.2" opacity=".7">
            <line x1="200" y1="210" x2="200" y2="150"/><line x1="200" y1="210" x2="158" y2="167"/><line x1="200" y1="210" x2="242" y2="167"/>
            </g>
            <text x="200" y="232" text-anchor="middle" font-family="{$serif}" font-size="14" font-weight="700" fill="#fff">Geometry Box</text>
            SVG);
    }

    private static function covering(): string
    {
        return self::frame('#f3f1ec', '#e6e1d8', <<<'SVG'
            <ellipse cx="190" cy="268" rx="120" ry="11" fill="url(#shade)"/>
            <rect x="96" y="44" width="140" height="210" rx="4" fill="#c0392b"/>
            <rect x="96" y="44" width="14" height="210" rx="3" fill="#000" opacity=".2"/>
            <rect x="124" y="74" width="86" height="8" rx="4" fill="#fff" opacity=".85"/>
            <rect x="124" y="90" width="60" height="6" rx="3" fill="#fff" opacity=".6"/>
            <rect x="90" y="38" width="152" height="222" rx="6" fill="#dff1ff" opacity=".35" stroke="#9fc6e6" stroke-width="1.5"/>
            <path d="M120 38 L160 38 L100 150 L90 150 L90 90 Z" fill="#fff" opacity=".45"/>
            <path d="M200 260 L242 180 L242 210 L216 260 Z" fill="#fff" opacity=".35"/>
            <rect x="262" y="70" width="44" height="184" rx="22" fill="#d7ecfb" stroke="#9fc6e6" stroke-width="1.5"/>
            <ellipse cx="284" cy="72" rx="22" ry="8" fill="#eaf6ff" stroke="#9fc6e6" stroke-width="1.5"/>
            <ellipse cx="284" cy="72" rx="7" ry="3" fill="#9fc6e6"/>
            <path d="M262 120 L232 132 L232 200 L262 190 Z" fill="#dff1ff" opacity=".7" stroke="#9fc6e6" stroke-width="1.2"/>
            SVG);
    }

    // ── Book cover motifs (inside the cover, under the title) ──────────────

    private static function letters(string $accent): string
    {
        $serif = self::SERIF;

        return "<text x=\"152\" y=\"172\" font-family=\"{$serif}\" font-size=\"26\" font-weight=\"700\" fill=\"{$accent}\">Aa Bb</text>"
            ."<text x=\"152\" y=\"198\" font-family=\"{$serif}\" font-size=\"19\" fill=\"#fff\" opacity=\".8\">Cc Dd</text>";
    }

    private static function globe(string $land): string
    {
        return '<circle cx="190" cy="174" r="26" fill="#fff" fill-opacity=".14" stroke="#fff" stroke-width="2"/>'
            .'<ellipse cx="190" cy="174" rx="11" ry="26" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="1.5"/>'
            .'<line x1="164" y1="174" x2="216" y2="174" stroke="#fff" stroke-opacity=".55" stroke-width="1.5"/>'
            ."<path d=\"M174 162 q8 -8 16 -2 q6 6 -2 10 q-6 4 -4 10 q-6 2 -10 -6 q-4 -6 0 -12z\" fill=\"{$land}\"/>"
            ."<path d=\"M196 178 q8 -4 12 4 q2 8 -6 10 q-6 0 -6 -8z\" fill=\"{$land}\"/>";
    }

    private static function pattern(string $accent): string
    {
        return "<rect x=\"172\" y=\"152\" width=\"36\" height=\"36\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"2.5\"/>"
            ."<rect x=\"172\" y=\"152\" width=\"36\" height=\"36\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"2.5\" transform=\"rotate(45 190 170)\"/>"
            ."<circle cx=\"190\" cy=\"170\" r=\"7\" fill=\"{$accent}\"/>";
    }

    private static function monitor(string $accent): string
    {
        return '<rect x="160" y="150" width="64" height="42" rx="4" fill="#fff" fill-opacity=".9"/>'
            ."<rect x=\"165\" y=\"155\" width=\"54\" height=\"32\" rx=\"2\" fill=\"{$accent}\"/>"
            .'<rect x="170" y="161" width="26" height="3" rx="1.5" fill="#fff" opacity=".85"/>'
            .'<rect x="170" y="168" width="38" height="3" rx="1.5" fill="#fff" opacity=".6"/>'
            .'<rect x="170" y="175" width="18" height="3" rx="1.5" fill="#fff" opacity=".6"/>'
            .'<rect x="187" y="192" width="10" height="7" fill="#fff" fill-opacity=".9"/>'
            .'<rect x="177" y="199" width="30" height="4" rx="2" fill="#fff" fill-opacity=".9"/>';
    }

    private static function bulb(string $accent): string
    {
        return "<circle cx=\"190\" cy=\"168\" r=\"17\" fill=\"{$accent}\"/>"
            .'<rect x="183" y="183" width="14" height="10" rx="2" fill="#fff" fill-opacity=".85"/>'
            .'<rect x="185" y="193" width="10" height="4" rx="2" fill="#fff" fill-opacity=".6"/>'
            ."<g stroke=\"{$accent}\" stroke-width=\"2.5\" stroke-linecap=\"round\">"
            .'<line x1="164" y1="168" x2="169" y2="168"/><line x1="211" y1="168" x2="216" y2="168"/>'
            .'<line x1="172" y1="150" x2="176" y2="154"/><line x1="208" y1="150" x2="204" y2="154"/></g>'
            .'<path d="M184 172 q6 -8 12 0" stroke="#fff" stroke-width="2" fill="none" opacity=".7"/>';
    }

    private static function crescentStar(string $cover): string
    {
        return '<circle cx="184" cy="174" r="22" fill="#fff"/>'
            ."<circle cx=\"192\" cy=\"168\" r=\"19\" fill=\"{$cover}\"/>"
            .self::star(212, 160, 9, 3.8, '#fff');
    }

    private static function magnet(string $accent): string
    {
        return "<path d=\"M172 150 v22 a18 18 0 0 0 36 0 v-22\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"12\"/>"
            .'<rect x="166" y="146" width="12" height="12" fill="#e5e7eb"/><rect x="202" y="146" width="12" height="12" fill="#e5e7eb"/>'
            .'<g stroke="#fff" stroke-opacity=".6" stroke-width="2" stroke-linecap="round"><path d="M164 140 l-6 -6"/><path d="M216 140 l6 -6"/><path d="M190 138 v-6"/></g>';
    }

    private static function flask(string $accent): string
    {
        return '<path d="M178 146 h16 v16 l20 30 a5 5 0 0 1 -4 8 h-48 a5 5 0 0 1 -4 -8 l20 -30 z" fill="#fff" fill-opacity=".9"/>'
            ."<path d=\"M168 182 h36 l8 12 a5 5 0 0 1 -4 6 h-44 a5 5 0 0 1 -4 -6 z\" fill=\"{$accent}\"/>"
            .'<rect x="175" y="142" width="22" height="5" rx="2.5" fill="#fff"/>'
            .'<circle cx="182" cy="190" r="2.5" fill="#fff" opacity=".8"/><circle cx="194" cy="186" r="1.8" fill="#fff" opacity=".8"/>';
    }

    private static function leaf(string $accent): string
    {
        return "<path d=\"M162 198 C162 162 192 146 222 150 C220 180 198 200 162 198 Z\" fill=\"{$accent}\"/>"
            .'<path d="M166 194 C184 178 200 166 216 154" stroke="#fff" stroke-width="2" fill="none" opacity=".7"/>';
    }

    private static function az(string $accent): string
    {
        $serif = self::SERIF;

        return "<text x=\"152\" y=\"184\" font-family=\"{$serif}\" font-size=\"36\" font-weight=\"700\" fill=\"{$accent}\">A–Z</text>"
            ."<rect x=\"152\" y=\"194\" width=\"84\" height=\"3\" rx=\"1.5\" fill=\"{$accent}\" opacity=\".6\"/>";
    }

    /** A five-pointed star. */
    private static function star(float $cx, float $cy, float $outer, float $inner, string $fill): string
    {
        $points = [];
        for ($i = 0; $i < 10; $i++) {
            $radius = $i % 2 === 0 ? $outer : $inner;
            $angle = deg2rad(-90 + $i * 36);
            $points[] = round($cx + $radius * cos($angle), 1).','.round($cy + $radius * sin($angle), 1);
        }

        return '<polygon points="'.implode(' ', $points)."\" fill=\"{$fill}\"/>";
    }

    // ── Copies and diaries ────────────────────────────────────────────────

    /** @param  list<string>  $title */
    private static function copy(string $cover, array $title, string $label): string
    {
        $serif = self::SERIF;
        $sans = self::SANS;
        $size = min(17, intdiv(150, max(array_map('mb_strlen', $title))));
        $lines = '';
        foreach ($title as $i => $line) {
            $y = 98 + $i * ($size + 4);
            $lines .= "<text x=\"198\" y=\"{$y}\" text-anchor=\"middle\" font-family=\"{$serif}\" font-size=\"{$size}\" font-weight=\"700\" fill=\"#1f2937\">{$line}</text>";
        }

        return self::frame('#f2f4f8', '#e2e6ee', <<<SVG
            <ellipse cx="200" cy="270" rx="100" ry="11" fill="url(#shade)"/>
            <rect x="128" y="40" width="148" height="222" rx="3" fill="#fbf8f1" stroke="#d6cbb6"/>
            <rect x="122" y="34" width="148" height="222" rx="4" fill="{$cover}"/>
            <rect x="122" y="34" width="12" height="222" fill="#000" opacity=".16"/>
            <rect x="125" y="74" width="5" height="14" rx="1" fill="#e2e8f0"/>
            <rect x="125" y="200" width="5" height="14" rx="1" fill="#e2e8f0"/>
            <rect x="146" y="64" width="104" height="84" rx="8" fill="#fff"/>
            <rect x="146" y="64" width="104" height="10" rx="5" fill="{$cover}" opacity=".25"/>
            {$lines}
            <line x1="158" y1="138" x2="238" y2="138" stroke="#cbd5e1"/>
            <text x="198" y="188" text-anchor="middle" font-family="{$sans}" font-size="10" font-weight="700" letter-spacing="1.5" fill="#fff" opacity=".9">{$label}</text>
            <path d="M134 226 h136" stroke="#fff" stroke-opacity=".22" stroke-width="10"/>
            SVG);
    }

    // ── Pencils, markers, erasers ─────────────────────────────────────────

    private static function pencil(string $body, int $angle, int $dx, int $dy): string
    {
        return <<<SVG
            <g transform="translate({$dx} {$dy}) rotate({$angle} 200 150)">
            <ellipse cx="200" cy="176" rx="120" ry="7" fill="url(#shade)"/>
            <rect x="96" y="141" width="186" height="18" fill="{$body}"/>
            <rect x="96" y="141" width="186" height="6" fill="#fff" opacity=".28"/>
            <rect x="96" y="153" width="186" height="6" fill="#000" opacity=".08"/>
            <path d="M96 141 L62 150 L96 159 Z" fill="#e8c39e"/>
            <path d="M73 147 L62 150 L73 153 Z" fill="#374151"/>
            <rect x="282" y="139" width="18" height="22" fill="#b8bec6"/>
            <rect x="284" y="139" width="2" height="22" fill="#fff" opacity=".5"/>
            <rect x="300" y="139" width="22" height="22" rx="5" fill="#f4a3b4"/>
            </g>
            SVG;
    }

    /** An open box of colour pencils (or wax crayons) standing up. */
    private static function colourBox(string $box, string $label, bool $crayons): string
    {
        $colours = ['#ef4444', '#f97316', '#facc15', '#22c55e', '#14b8a6', '#3b82f6', '#8b5cf6', '#ec4899'];
        $items = '';
        foreach ($colours as $i => $colour) {
            $x = 112 + $i * 22;
            if ($crayons) {
                $top = 96 + ($i % 2) * 8;
                $items .= "<rect x=\"{$x}\" y=\"{$top}\" width=\"18\" height=\"110\" rx=\"3\" fill=\"{$colour}\"/>"
                    ."<path d=\"M{$x} {$top} q9 -24 18 0 z\" fill=\"{$colour}\"/>"
                    .'<rect x="'.$x.'" y="'.($top + 16).'" width="18" height="5" fill="#000" opacity=".18"/>';
            } else {
                $top = 88 + ($i % 3) * 6;
                $items .= "<rect x=\"{$x}\" y=\"{$top}\" width=\"16\" height=\"120\" fill=\"{$colour}\"/>"
                    .'<path d="M'.$x.' '.$top.' L'.($x + 16).' '.$top.' L'.($x + 8).' '.($top - 22).' Z" fill="#e8c39e"/>'
                    .'<path d="M'.($x + 5).' '.($top - 14).' L'.($x + 11).' '.($top - 14).' L'.($x + 8).' '.($top - 22)." Z\" fill=\"{$colour}\"/>";
            }
        }
        $sans = self::SANS;

        return self::frame('#f6f1e7', '#ebe3d3', <<<SVG
            <ellipse cx="200" cy="258" rx="124" ry="11" fill="url(#shade)"/>
            <rect x="104" y="138" width="192" height="20" rx="4" fill="{$box}" opacity=".7"/>
            {$items}
            <rect x="100" y="150" width="200" height="100" rx="8" fill="{$box}"/>
            <rect x="100" y="150" width="200" height="12" rx="6" fill="#fff" opacity=".15"/>
            <rect x="126" y="178" width="148" height="44" rx="8" fill="#fff"/>
            <text x="200" y="206" text-anchor="middle" font-family="{$sans}" font-size="13" font-weight="700" fill="{$box}">{$label}</text>
            SVG);
    }

    private static function marker(string $ink, int $angle, int $dx, int $dy): string
    {
        return <<<SVG
            <g transform="translate({$dx} {$dy}) rotate({$angle} 200 150)">
            <ellipse cx="200" cy="178" rx="120" ry="7" fill="url(#shade)"/>
            <path d="M66 150 L86 143 L86 157 Z" fill="{$ink}"/>
            <rect x="86" y="137" width="58" height="26" rx="6" fill="{$ink}"/>
            <rect x="92" y="133" width="44" height="6" rx="3" fill="{$ink}"/>
            <rect x="144" y="139" width="164" height="22" rx="8" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.5"/>
            <rect x="196" y="139" width="64" height="22" fill="{$ink}" opacity=".9"/>
            <rect x="300" y="140" width="16" height="20" rx="6" fill="{$ink}"/>
            <rect x="148" y="142" width="44" height="4" rx="2" fill="#fff" opacity=".6"/>
            </g>
            SVG;
    }

    private static function highlighter(string $ink, int $angle, int $dx, int $dy): string
    {
        return <<<SVG
            <g transform="translate({$dx} {$dy}) rotate({$angle} 200 150)">
            <ellipse cx="200" cy="182" rx="120" ry="7" fill="url(#shade)"/>
            <path d="M74 142 L96 136 L96 164 L74 158 Z" fill="{$ink}"/>
            <rect x="96" y="128" width="64" height="44" rx="10" fill="{$ink}"/>
            <rect x="96" y="128" width="64" height="44" rx="10" fill="#000" opacity=".12"/>
            <rect x="160" y="130" width="150" height="40" rx="12" fill="{$ink}"/>
            <rect x="166" y="135" width="138" height="8" rx="4" fill="#fff" opacity=".35"/>
            <rect x="298" y="132" width="14" height="36" rx="7" fill="#000" opacity=".12"/>
            </g>
            SVG;
    }

    private static function eraser(): string
    {
        $sans = self::SANS;

        return self::frame('#eef2f7', '#dfe6ee', <<<SVG
            <ellipse cx="200" cy="236" rx="110" ry="12" fill="url(#shade)"/>
            <g transform="rotate(-10 200 170)">
            <rect x="120" y="120" width="160" height="80" rx="12" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/>
            <rect x="176" y="114" width="104" height="92" rx="6" fill="#2563eb"/>
            <rect x="176" y="114" width="104" height="14" fill="#fff" opacity=".2"/>
            <text x="228" y="168" text-anchor="middle" font-family="{$sans}" font-size="16" font-weight="700" fill="#fff" letter-spacing="1">ERASER</text>
            <text x="228" y="186" text-anchor="middle" font-family="{$sans}" font-size="9" fill="#fff" opacity=".85" letter-spacing="1">DUST FREE</text>
            </g>
            SVG);
    }

    private static function sharpener(): string
    {
        return self::frame('#eef2f7', '#dfe6ee', <<<'SVG'
            <defs><linearGradient id="metal" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#eef0f3"/><stop offset="1" stop-color="#9ca3af"/></linearGradient></defs>
            <ellipse cx="200" cy="236" rx="90" ry="11" fill="url(#shade)"/>
            <rect x="140" y="110" width="120" height="110" rx="10" fill="url(#metal)" stroke="#6b7280" stroke-width="2"/>
            <g stroke="#6b7280" stroke-width="2" opacity=".45"><line x1="150" y1="126" x2="150" y2="204"/><line x1="250" y1="126" x2="250" y2="204"/></g>
            <circle cx="200" cy="168" r="22" fill="#4b5563"/>
            <circle cx="200" cy="168" r="9" fill="#111827"/>
            <rect x="174" y="122" width="54" height="12" rx="2" fill="#d1d5db" stroke="#6b7280"/>
            <circle cx="202" cy="128" r="3" fill="#6b7280"/>
            SVG);
    }

    // ── Geometry, art and lab ─────────────────────────────────────────────

    private static function ruler(): string
    {
        $ticks = '';
        $numbers = '';
        for ($cm = 0; $cm <= 30; $cm++) {
            $x = 52 + $cm * 10;
            $ticks .= '<line x1="'.$x.'" y1="126" x2="'.$x.'" y2="'.(126 + ($cm % 5 === 0 ? 14 : 9)).'"/>';
            if ($cm < 30) {
                $ticks .= '<line x1="'.($x + 5).'" y1="126" x2="'.($x + 5).'" y2="131"/>';
            }
            if ($cm % 5 === 0) {
                $numbers .= '<text x="'.$x.'" y="152" text-anchor="middle" font-family="'.self::SANS.'" font-size="8" fill="#1e3a8a">'.$cm.'</text>';
            }
        }

        return self::frame('#eef3fb', '#dce6f5', <<<SVG
            <ellipse cx="200" cy="232" rx="150" ry="10" fill="url(#shade)"/>
            <g transform="rotate(-16 200 150)">
            <rect x="40" y="126" width="320" height="48" rx="4" fill="#dbeafe" fill-opacity=".9" stroke="#60a5fa" stroke-width="1.5"/>
            <g stroke="#1e3a8a" stroke-width="1.2">{$ticks}</g>
            {$numbers}
            <rect x="44" y="164" width="312" height="6" rx="3" fill="#fff" opacity=".5"/>
            </g>
            SVG);
    }

    private static function glueStick(): string
    {
        $sans = self::SANS;

        return self::frame('#f4f0fb', '#e6dff3', <<<SVG
            <ellipse cx="200" cy="264" rx="60" ry="9" fill="url(#shade)"/>
            <rect x="168" y="112" width="64" height="148" rx="10" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/>
            <rect x="168" y="150" width="64" height="70" fill="#7c3aed"/>
            <text x="200" y="190" text-anchor="middle" font-family="{$sans}" font-size="16" font-weight="700" fill="#fff">GLUE</text>
            <text x="200" y="206" text-anchor="middle" font-family="{$sans}" font-size="8" fill="#fff" opacity=".85" letter-spacing="1">STICK 21 G</text>
            <rect x="176" y="248" width="48" height="12" rx="4" fill="#cbd5e1"/>
            <rect x="164" y="56" width="72" height="60" rx="12" fill="#7c3aed"/>
            <rect x="164" y="104" width="72" height="12" fill="#000" opacity=".15"/>
            <rect x="172" y="62" width="10" height="44" rx="5" fill="#fff" opacity=".3"/>
            SVG);
    }

    private static function scissors(): string
    {
        return self::frame('#fdf1f1', '#f3e1e1', <<<'SVG'
            <ellipse cx="200" cy="252" rx="120" ry="10" fill="url(#shade)"/>
            <g transform="rotate(-28 200 150)">
            <path d="M206 147 L348 136 Q352 140 348 144 L206 153 Z" fill="#e2e8f0" stroke="#94a3b8" stroke-width="1.5"/>
            <path d="M206 147 L348 164 Q352 160 348 156 L206 153 Z" fill="#cbd5e1" stroke="#94a3b8" stroke-width="1.5"/>
            <ellipse cx="134" cy="124" rx="34" ry="20" fill="none" stroke="#ef4444" stroke-width="12"/>
            <ellipse cx="134" cy="176" rx="34" ry="20" fill="none" stroke="#ef4444" stroke-width="12"/>
            <path d="M164 132 L206 150 M164 168 L206 150" stroke="#ef4444" stroke-width="12" stroke-linecap="round"/>
            <circle cx="206" cy="150" r="5" fill="#64748b"/>
            </g>
            SVG);
    }

    private static function calculator(): string
    {
        $buttons = '';
        for ($row = 0; $row < 5; $row++) {
            for ($col = 0; $col < 4; $col++) {
                $fill = $col === 3 ? '#f97316' : ($row === 0 ? '#6b7280' : '#374151');
                $buttons .= '<rect x="'.(146 + $col * 28).'" y="'.(124 + $row * 26).'" width="24" height="20" rx="4" fill="'.$fill.'"/>';
            }
        }
        $sans = self::SANS;

        return self::frame('#eef1f6', '#dde3ec', <<<SVG
            <ellipse cx="200" cy="268" rx="90" ry="9" fill="url(#shade)"/>
            <rect x="130" y="48" width="140" height="216" rx="14" fill="#1f2937" stroke="#111827" stroke-width="2"/>
            <rect x="146" y="64" width="108" height="46" rx="6" fill="#b7cbb0"/>
            <text x="246" y="98" text-anchor="end" font-family="{$sans}" font-size="26" fill="#1f2937">1,250</text>
            {$buttons}
            SVG);
    }

    private static function paintSet(): string
    {
        $colours = ['#ef4444', '#f97316', '#facc15', '#84cc16', '#22c55e', '#06b6d4', '#3b82f6', '#6366f1', '#a855f7', '#ec4899', '#92400e', '#111827'];
        $pans = '';
        foreach ($colours as $i => $colour) {
            $x = 108 + ($i % 6) * 32;
            $y = 132 + intdiv($i, 6) * 40;
            $pans .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"26\" height=\"32\" rx=\"6\" fill=\"{$colour}\"/>"
                .'<rect x="'.($x + 4).'" y="'.($y + 4).'" width="6" height="10" rx="3" fill="#fff" opacity=".35"/>';
        }

        return self::frame('#f6f1e7', '#ebe3d3', <<<SVG
            <ellipse cx="200" cy="248" rx="130" ry="11" fill="url(#shade)"/>
            <rect x="92" y="114" width="216" height="118" rx="14" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/>
            <rect x="92" y="96" width="216" height="24" rx="10" fill="#1d4ed8"/>
            {$pans}
            <g transform="rotate(-12 200 218)">
            <rect x="100" y="214" width="166" height="7" rx="3.5" fill="#b45309"/>
            <rect x="266" y="213" width="18" height="9" fill="#cbd5e1"/>
            <path d="M284 213 q16 4 22 4.5 q-6 .5 -22 4.5 z" fill="#3f2a1d"/>
            </g>
            SVG);
    }

    private static function posterColours(): string
    {
        $colours = ['#ef4444', '#facc15', '#3b82f6', '#22c55e', '#f97316', '#a855f7'];
        $jars = '';
        foreach ($colours as $i => $colour) {
            $x = 118 + ($i % 3) * 58;
            $y = 84 + intdiv($i, 3) * 86;
            $jars .= '<rect x="'.$x.'" y="'.($y + 14).'" width="50" height="58" rx="8" fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1.5"/>'
                .'<rect x="'.($x + 4).'" y="'.($y + 34).'" width="42" height="34" rx="6" fill="'.$colour.'"/>'
                .'<rect x="'.($x - 2).'" y="'.$y.'" width="54" height="18" rx="6" fill="'.$colour.'"/>'
                .'<rect x="'.($x + 6).'" y="'.($y + 20).'" width="6" height="40" rx="3" fill="#fff" opacity=".5"/>';
        }

        return self::frame('#f6f1e7', '#ebe3d3', '<ellipse cx="200" cy="258" rx="110" ry="10" fill="url(#shade)"/>'.$jars);
    }

    private static function sketchbook(): string
    {
        $serif = self::SERIF;
        $spiral = implode('', array_map(fn ($x) => "<circle cx=\"{$x}\" cy=\"52\" r=\"5\" fill=\"none\" stroke=\"#9ca3af\" stroke-width=\"2.5\"/>", range(118, 286, 14)));

        return self::frame('#f3f1ec', '#e6e1d8', <<<SVG
            <ellipse cx="200" cy="270" rx="110" ry="10" fill="url(#shade)"/>
            <rect x="104" y="46" width="192" height="220" rx="6" fill="#1f2937"/>
            <rect x="110" y="58" width="180" height="200" rx="3" fill="#fffdf7"/>
            {$spiral}
            <path d="M130 212 L170 152 L196 184 L222 142 L270 212 Z" fill="none" stroke="#6b7280" stroke-width="2" stroke-linejoin="round"/>
            <path d="M180 198 l10 -12 M190 202 l12 -14 M200 206 l14 -16" stroke="#9ca3af" stroke-width="1.5"/>
            <circle cx="252" cy="102" r="16" fill="none" stroke="#6b7280" stroke-width="2"/>
            <text x="200" y="244" text-anchor="middle" font-family="{$serif}" font-size="12" font-style="italic" fill="#9ca3af">sketch book · A4</text>
            SVG);
    }

    private static function brush(string $handle, string $paint, int $angle, int $dy): string
    {
        return <<<SVG
            <g transform="translate(0 {$dy}) rotate({$angle} 200 150)">
            <rect x="70" y="146" width="170" height="8" rx="4" fill="{$handle}"/>
            <rect x="240" y="144" width="30" height="12" rx="2" fill="#cbd5e1"/>
            <rect x="240" y="146" width="30" height="2" fill="#fff" opacity=".6"/>
            <path d="M270 144 Q300 146 318 150 Q300 154 270 156 Z" fill="#3f2a1d"/>
            <path d="M300 147 Q312 149 318 150 Q312 151 300 153 Z" fill="{$paint}"/>
            </g>
            SVG;
    }

    private static function brushes(): string
    {
        return self::frame('#f6f1e7', '#ebe3d3', '<ellipse cx="200" cy="250" rx="130" ry="10" fill="url(#shade)"/>'
            .self::brush('#b45309', '#ef4444', -30, -36).self::brush('#1d4ed8', '#3b82f6', -22, -12)
            .self::brush('#15803d', '#facc15', -14, 12).self::brush('#111827', '#22c55e', -6, 36));
    }

    // ── Files and office ──────────────────────────────────────────────────

    private static function stapler(): string
    {
        return self::frame('#eef1f6', '#dde3ec', <<<'SVG'
            <ellipse cx="206" cy="232" rx="130" ry="10" fill="url(#shade)"/>
            <rect x="92" y="204" width="228" height="20" rx="8" fill="#334155"/>
            <path d="M100 204 V182 Q100 166 118 164 L300 150 Q318 150 318 166 V176 Q318 186 304 188 L120 204 Z" fill="#dc2626"/>
            <path d="M118 172 L300 158" stroke="#fff" stroke-opacity=".35" stroke-width="4" stroke-linecap="round"/>
            <circle cx="112" cy="196" r="7" fill="#94a3b8"/>
            <rect x="286" y="200" width="30" height="6" rx="2" fill="#94a3b8"/>
            SVG);
    }

    private static function clipFile(): string
    {
        $lines = implode('', array_map(fn ($y) => "<line x1=\"150\" y1=\"{$y}\" x2=\"250\" y2=\"{$y}\" stroke=\"#cbd5e1\"/>", range(112, 236, 14)));

        return self::frame('#eef3fb', '#dce6f5', <<<SVG
            <ellipse cx="200" cy="270" rx="96" ry="10" fill="url(#shade)"/>
            <rect x="124" y="54" width="152" height="210" rx="10" fill="#2563eb"/>
            <rect x="138" y="76" width="124" height="174" rx="3" fill="#fff"/>
            <rect x="150" y="92" width="70" height="6" rx="3" fill="#94a3b8"/>
            {$lines}
            <rect x="168" y="44" width="64" height="30" rx="6" fill="#d1d5db" stroke="#6b7280" stroke-width="2"/>
            <rect x="186" y="36" width="28" height="14" rx="7" fill="none" stroke="#6b7280" stroke-width="3"/>
            SVG);
    }

    private static function documentBag(string $colour): string
    {
        $lines = implode('', array_map(fn ($y) => "<line x1=\"164\" y1=\"{$y}\" x2=\"256\" y2=\"{$y}\" stroke=\"#cbd5e1\"/>", range(124, 208, 14)));

        return self::frame('#f2f4f8', '#e2e6ee', <<<SVG
            <ellipse cx="200" cy="254" rx="120" ry="10" fill="url(#shade)"/>
            <rect x="150" y="100" width="120" height="130" rx="3" fill="#fff" stroke="#e2e8f0"/>
            {$lines}
            <rect x="96" y="80" width="208" height="160" rx="10" fill="{$colour}" fill-opacity=".22" stroke="{$colour}" stroke-width="2.5"/>
            <rect x="96" y="80" width="208" height="16" rx="8" fill="{$colour}"/>
            <rect x="250" y="76" width="14" height="24" rx="4" fill="#e5e7eb" stroke="#9ca3af"/>
            <path d="M112 224 L168 112" stroke="#fff" stroke-opacity=".55" stroke-width="8" stroke-linecap="round"/>
            SVG);
    }

    // ── Bags and bottles ──────────────────────────────────────────────────

    private static function bag(string $colour): string
    {
        $sans = self::SANS;

        return self::frame('#f2f4f8', '#e2e6ee', <<<SVG
            <ellipse cx="200" cy="270" rx="96" ry="10" fill="url(#shade)"/>
            <path d="M182 68 Q182 40 200 40 Q218 40 218 68" fill="none" stroke="{$colour}" stroke-width="9" stroke-linecap="round"/>
            <path d="M136 98 Q136 66 200 66 Q264 66 264 98 L272 246 Q272 264 254 264 L146 264 Q128 264 128 246 Z" fill="{$colour}"/>
            <path d="M140 96 Q140 72 200 72 Q260 72 260 96" fill="none" stroke="#fff" stroke-opacity=".18" stroke-width="6"/>
            <rect x="128" y="122" width="12" height="110" rx="6" fill="#000" fill-opacity=".2"/>
            <rect x="260" y="122" width="12" height="110" rx="6" fill="#000" fill-opacity=".2"/>
            <rect x="152" y="170" width="96" height="78" rx="16" fill="#000" fill-opacity=".18"/>
            <rect x="160" y="184" width="80" height="4" rx="2" fill="#fff" fill-opacity=".5"/>
            <rect x="230" y="180" width="8" height="14" rx="2" fill="#e5e7eb"/>
            <rect x="174" y="106" width="52" height="26" rx="6" fill="#fff" fill-opacity=".88"/>
            <text x="200" y="123" text-anchor="middle" font-family="{$sans}" font-size="9" font-weight="700" fill="{$colour}" letter-spacing="1">SCHOOL</text>
            SVG);
    }

    private static function bottle(string $colour): string
    {
        $sans = self::SANS;

        return self::frame('#eef4fb', '#dde8f3', <<<SVG
            <ellipse cx="200" cy="270" rx="70" ry="9" fill="url(#shade)"/>
            <rect x="180" y="40" width="40" height="16" rx="6" fill="{$colour}"/>
            <rect x="172" y="54" width="56" height="28" rx="8" fill="{$colour}"/>
            <rect x="172" y="74" width="56" height="8" fill="#000" fill-opacity=".15"/>
            <path d="M170 86 H230 Q246 98 246 118 V246 Q246 262 230 262 H170 Q154 262 154 246 V118 Q154 98 170 86 Z" fill="{$colour}" fill-opacity=".3" stroke="{$colour}" stroke-width="2.5"/>
            <rect x="154" y="150" width="92" height="64" fill="{$colour}" fill-opacity=".85"/>
            <path d="M166 110 V240" stroke="#fff" stroke-opacity=".55" stroke-width="7" stroke-linecap="round"/>
            <text x="200" y="188" text-anchor="middle" font-family="{$sans}" font-size="13" font-weight="700" fill="#fff">750 ml</text>
            SVG);
    }

    private static function lunchBox(string $colour): string
    {
        return self::frame('#fdf2f8', '#f3e3ec', <<<SVG
            <ellipse cx="200" cy="254" rx="120" ry="10" fill="url(#shade)"/>
            <path d="M176 114 Q176 94 200 94 Q224 94 224 114" fill="none" stroke="{$colour}" stroke-width="8" stroke-linecap="round"/>
            <rect x="104" y="140" width="192" height="104" rx="16" fill="{$colour}"/>
            <rect x="98" y="114" width="204" height="40" rx="14" fill="{$colour}"/>
            <rect x="98" y="114" width="204" height="40" rx="14" fill="#000" fill-opacity=".12"/>
            <rect x="112" y="130" width="20" height="34" rx="5" fill="#fff" fill-opacity=".9"/>
            <rect x="268" y="130" width="20" height="34" rx="5" fill="#fff" fill-opacity=".9"/>
            <circle cx="200" cy="200" r="22" fill="#fff" fill-opacity=".88"/>
            <circle cx="192" cy="196" r="3" fill="{$colour}"/><circle cx="208" cy="196" r="3" fill="{$colour}"/>
            <path d="M190 206 Q200 214 210 206" stroke="{$colour}" stroke-width="3" fill="none" stroke-linecap="round"/>
            SVG);
    }

    // ── Uniforms ──────────────────────────────────────────────────────────

    private static function trousers(): string
    {
        return self::frame('#eef1f6', '#dde3ec', <<<'SVG'
            <ellipse cx="200" cy="270" rx="100" ry="9" fill="url(#shade)"/>
            <path d="M136 52 H264 L280 262 H214 L200 118 L186 262 H120 Z" fill="#6b7280" stroke="#4b5563" stroke-width="2" stroke-linejoin="round"/>
            <rect x="136" y="52" width="128" height="18" fill="#4b5563"/>
            <g fill="#374151"><rect x="150" y="50" width="6" height="22" rx="2"/><rect x="197" y="50" width="6" height="22" rx="2"/><rect x="244" y="50" width="6" height="22" rx="2"/></g>
            <path d="M200 70 V118" stroke="#4b5563" stroke-width="2"/>
            <path d="M148 76 Q160 96 176 84 M252 76 Q240 96 224 84" stroke="#4b5563" stroke-width="2" fill="none"/>
            <path d="M158 122 L150 256 M242 122 L250 256" stroke="#9ca3af" stroke-width="1.5" opacity=".7"/>
            SVG);
    }

    private static function sweater(): string
    {
        $ribs = implode('', array_map(fn ($x) => "<line x1=\"{$x}\" y1=\"238\" x2=\"{$x}\" y2=\"252\"/>", range(138, 262, 8)));

        return self::frame('#e6f1fa', '#cfe2f2', <<<SVG
            <ellipse cx="200" cy="268" rx="120" ry="10" fill="url(#shade)"/>
            <path d="M160 56 L116 70 L74 206 L104 216 L132 130 L132 254 L268 254 L268 130 L296 216 L326 206 L284 70 L240 56 L200 128 Z" fill="#1e2a4a" stroke="#0f172a" stroke-width="2" stroke-linejoin="round"/>
            <path d="M160 56 L200 128 L240 56" fill="none" stroke="#c7d2fe" stroke-width="6" stroke-linejoin="round"/>
            <rect x="132" y="236" width="136" height="18" fill="#0f172a" fill-opacity=".45"/>
            <g stroke="#0f172a" stroke-opacity=".6">{$ribs}</g>
            <path d="M74 206 L104 216 L100 228 L70 218 Z" fill="#0f172a" fill-opacity=".6"/>
            <path d="M296 216 L326 206 L330 218 L300 228 Z" fill="#0f172a" fill-opacity=".6"/>
            <circle cx="240" cy="152" r="10" fill="#facc15"/>
            SVG);
    }

    private static function tie(): string
    {
        $stripes = '';
        for ($y = 20; $y < 300; $y += 26) {
            $stripes .= "<rect x=\"120\" y=\"{$y}\" width=\"160\" height=\"9\" fill=\"#facc15\" transform=\"rotate(-35 200 {$y})\"/>";
        }
        $shape = 'M182 46 H218 L226 72 L210 84 L236 226 L200 266 L164 226 L190 84 L174 72 Z';

        return self::frame('#eef1f6', '#dde3ec', <<<SVG
            <defs><clipPath id="tieshape"><path d="{$shape}"/></clipPath></defs>
            <ellipse cx="200" cy="274" rx="60" ry="8" fill="url(#shade)"/>
            <g clip-path="url(#tieshape)"><rect x="140" y="30" width="120" height="250" fill="#7f1d1d"/>{$stripes}</g>
            <path d="M182 46 H218 L226 72 L210 84 H190 L174 72 Z" fill="#000" fill-opacity=".18"/>
            <path d="{$shape}" fill="none" stroke="#450a0a" stroke-width="2" stroke-linejoin="round"/>
            SVG);
    }

    private static function sock(int $dx): string
    {
        $ribs = implode('', array_map(fn ($x) => "<line x1=\"{$x}\" y1=\"58\" x2=\"{$x}\" y2=\"90\"/>", range(156, 192, 6)));

        return <<<SVG
            <g transform="translate({$dx} 0)">
            <path d="M150 46 H198 V170 Q198 186 210 196 L246 226 Q262 240 248 254 Q236 266 220 254 L160 206 Q150 196 150 180 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2" stroke-linejoin="round"/>
            <g stroke="#e2e8f0" stroke-width="1.5">{$ribs}</g>
            <rect x="151" y="96" width="46" height="8" fill="#1e3a8a"/>
            <path d="M216 250 Q234 264 248 252 Q260 240 248 228 L240 222 Q230 240 216 250 Z" fill="#e2e8f0"/>
            </g>
            SVG;
    }

    private static function socks(): string
    {
        return self::frame('#eef3fb', '#dce6f5', '<ellipse cx="210" cy="270" rx="110" ry="9" fill="url(#shade)"/>'.self::sock(34).self::sock(-26));
    }

    // ── Cards ─────────────────────────────────────────────────────────────

    private static function flashCards(): string
    {
        $serif = self::SERIF;
        $sans = self::SANS;
        $cards = '';
        foreach ([['A', 'Apple', '#ef4444', -14], ['B', 'Ball', '#3b82f6', 0], ['C', 'Cat', '#22c55e', 14]] as [$letter, $word, $colour, $angle]) {
            $cards .= <<<SVG
                <g transform="rotate({$angle} 200 270)">
                <rect x="140" y="58" width="120" height="172" rx="10" fill="#fff" stroke="#e2e8f0" stroke-width="2"/>
                <rect x="148" y="66" width="104" height="156" rx="6" fill="none" stroke="{$colour}" stroke-width="3"/>
                <text x="200" y="170" text-anchor="middle" font-family="{$serif}" font-size="72" font-weight="700" fill="{$colour}">{$letter}</text>
                <text x="200" y="204" text-anchor="middle" font-family="{$sans}" font-size="12" fill="#64748b">{$word}</text>
                </g>
                SVG;
        }

        return self::frame('#fdf8ee', '#f2e9d6', '<ellipse cx="200" cy="262" rx="120" ry="10" fill="url(#shade)"/>'.$cards);
    }
}
