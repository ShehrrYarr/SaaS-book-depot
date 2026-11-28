<?php

namespace Database\Seeders;

/**
 * Drawn pictures (SVG) for the demo catalog's made-up items, so the demo
 * till looks like a real shop's: textbook covers in their publisher's
 * colours, a register, a shirt, pens and chart paper by colour, a ream,
 * a geometry box and book covering. 400 × 300, the till card's shape.
 *
 * Code only: uploaded pictures are always redrawn as WebP (ProductImages),
 * never stored as SVG.
 */
final class DemoPictures
{
    private const SERIF = "Georgia, 'Times New Roman', serif";

    private const SANS = 'Arial, Helvetica, sans-serif';

    /** Pen and chart paper colours by option value. */
    private const INKS = ['Blue' => '#1d4ed8', 'Black' => '#1f2937', 'Red' => '#dc2626'];

    private const SHEETS = ['White' => '#ffffff', 'Pink' => '#f9a8c9', 'Yellow' => '#fde68a', 'Sky blue' => '#93c5fd'];

    /** The item's picture, or null when there's no drawing for it. */
    public static function product(string $name): ?string
    {
        return match ($name) {
            'Crescent English Reader 5' => self::textbook(['Crescent', 'English', 'Reader'], 'CRESCENT PRESS', '#1f3a68', '#f2b33d', self::crescent()),
            'Lyceum Mathematics 5' => self::textbook(['Lyceum', 'Mathematics'], 'LYCEUM PUBLISHERS', '#a8322a', '#ffd166', self::sums()),
            'Indus Urdu Kitab 5' => self::textbook(['Indus', 'Urdu Kitab'], 'INDUS BOOKS', '#1e6b4f', '#f4d35e', self::urdu()),
            'Bright Science 5' => self::textbook(['Bright', 'Science'], 'BRIGHT MINDS', '#4a3b8c', '#6ee7b7', self::atom()),
            'Register 200 pages (A4)' => self::register(),
            'School shirt (white)' => self::shirt(),
            'Roshan ball pen' => self::pens(),
            'Chart paper' => self::sheets(array_values(self::SHEETS)),
            'A4 printing paper 70 gsm' => self::ream(),
            'Geometry box (standard)' => self::geometryBox(),
            'Book covering (per book)' => self::covering(),
            default => null,
        };
    }

    /** A variant's own picture (a pen or a sheet in its colour), or null to use the item's. */
    public static function variant(string $product, string $option): ?string
    {
        return match (true) {
            $product === 'Roshan ball pen' && isset(self::INKS[$option]) => self::frame('#eef2f7', '#dfe6ee', self::pen(self::INKS[$option], -24, 0, 0)),
            $product === 'Chart paper' && isset(self::SHEETS[$option]) => self::sheets([self::SHEETS[$option]]),
            default => null,
        };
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

    /** @param  list<string>  $title */
    private static function textbook(array $title, string $publisher, string $cover, string $accent, string $motif): string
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

        return self::frame('#f6f1e7', '#ebe3d3', <<<SVG
            <ellipse cx="206" cy="270" rx="100" ry="11" fill="url(#shade)"/>
            <rect x="133" y="40" width="146" height="224" rx="4" fill="#f4efe4" stroke="#d9cfbd"/>
            <rect x="124" y="34" width="148" height="226" rx="5" fill="{$cover}"/>
            <rect x="124" y="34" width="15" height="226" rx="4" fill="#000" opacity=".2"/>
            <rect x="139" y="34" width="2" height="226" fill="#fff" opacity=".18"/>
            <rect x="150" y="54" width="60" height="4" rx="2" fill="{$accent}"/>
            {$lines}
            {$motif}
            <circle cx="238" cy="212" r="21" fill="{$accent}"/>
            <text x="238" y="222" text-anchor="middle" font-family="{$serif}" font-size="27" font-weight="700" fill="{$cover}">5</text>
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

    private static function pens(): string
    {
        return self::frame('#eef2f7', '#dfe6ee',
            self::pen(self::INKS['Red'], -32, 0, -38).self::pen(self::INKS['Black'], -24, 0, 0).self::pen(self::INKS['Blue'], -16, 0, 38));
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
}
