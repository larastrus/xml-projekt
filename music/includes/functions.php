<?php

    const XML_FILE = __DIR__ . '/../data/pjesme.xml';

    function h($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    function formatirajTrajanje(int $sekunde): string {
        return floor($sekunde / 60) . ':' . str_pad($sekunde % 60, 2, '0', STR_PAD_LEFT);
    }

    function ucitajXML(): SimpleXMLElement {
        if (!file_exists(XML_FILE)) {
            file_put_contents(XML_FILE, '<?xml version="1.0" encoding="UTF-8"?><pjesme></pjesme>');
        }

        return simplexml_load_file(XML_FILE);
    }

    function spremiXML(SimpleXMLElement $xml): void {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());

        file_put_contents(XML_FILE, $dom->saveXML());
    }

    function pjesmaUNiz(SimpleXMLElement $p): array {
        return [
            'id'       => (int)$p['id'],
            'naslov'   => (string)$p->naslov,
            'izvodjac' => (string)$p->izvodjac,
            'album'    => (string)$p->album,
            'zanr'     => (string)$p->zanr,
            'godina'   => (int)$p->godina,
            'trajanje' => (int)$p->trajanje,
            'ocjena'   => (float)$p->ocjena,
            'cover'    => (string)$p->cover,
            'opis'     => (string)$p->opis
        ];
    }

    function dohvatiSvePjesme(): array {
        $xml = ucitajXML();
        $pjesme = [];

        foreach ($xml->pjesma as $p) {
            $pjesme[] = pjesmaUNiz($p);
        }

        return $pjesme;
    }

    function dohvatiPjesmuPoId(int $id): ?array {
        foreach (dohvatiSvePjesme() as $pjesma) {
            if ($pjesma['id'] === $id) {
                return $pjesma;
            }
        }

        return null;
    }

    function dodajPjesmu(array $podaci): int {
        $xml = ucitajXML();
        $maxId = 0;

        foreach ($xml->pjesma as $p) {
            $maxId = max($maxId, (int)$p['id']);
        }

        $id = $maxId + 1;

        $nova = $xml->addChild('pjesma');
        $nova->addAttribute('id', (string)$id);

        upisiPolja($nova, $podaci);
        spremiXML($xml);

        return $id;
    }

    function azurirajPjesmu(int $id, array $podaci): bool {
        $xml = ucitajXML();

        foreach ($xml->pjesma as $p) {
            if ((int)$p['id'] === $id) {
                upisiPolja($p, $podaci, true);
                spremiXML($xml);
                return true;
            }
        }

        return false;
    }

    function obrisiPjesmu(int $id): bool {
        $xml = ucitajXML();

        for ($i = 0; $i < count($xml->pjesma); $i++) {
            if ((int)$xml->pjesma[$i]['id'] === $id) {
                unset($xml->pjesma[$i]);
                spremiXML($xml);
                return true;
            }
        }

        return false;
    }

    function upisiPolja(SimpleXMLElement $p, array $d, bool $edit = false): void {
        $polja = [
            'naslov',
            'izvodjac',
            'album',
            'zanr',
            'godina',
            'trajanje',
            'ocjena',
            'cover',
            'opis'
        ];

        foreach ($polja as $polje) {
            $vrijednost = $d[$polje] ?? '';

            if (in_array($polje, ['godina', 'trajanje'])) {
                $vrijednost = (int)$vrijednost;
            } elseif ($polje === 'ocjena') {
                $vrijednost = (float)$vrijednost;
            } else {
                $vrijednost = h($vrijednost);
            }

            if ($edit) {
                $p->$polje = $vrijednost;
            } else {
                $p->addChild($polje, (string)$vrijednost);
            }
        }
    }

    function pretraga(string $upit): array {
        $upit = mb_strtolower($upit);

        return array_values(array_filter(dohvatiSvePjesme(), function ($p) use ($upit) {
            return str_contains(mb_strtolower($p['naslov']), $upit) ||
                str_contains(mb_strtolower($p['izvodjac']), $upit) ||
                str_contains(mb_strtolower($p['album']), $upit) ||
                str_contains(mb_strtolower($p['zanr']), $upit);
        }));
    }

    function itunesPretraga(string $upit, int $limit = 8): array {
        $url = 'https://itunes.apple.com/search?term=' . urlencode($upit) . '&media=music&entity=song&limit=' . $limit;

        $json = file_get_contents($url);

        if ($json === false) {
            return [];
        }

        $data = json_decode($json, true);
        $rezultati = [];

        foreach ($data['results'] ?? [] as $p) {
            $rezultati[] = [
                'naslov'   => $p['trackName'] ?? '',
                'izvodjac' => $p['artistName'] ?? '',
                'album'    => $p['collectionName'] ?? '',
                'zanr'     => $p['primaryGenreName'] ?? 'Nepoznato',
                'godina'   => isset($p['releaseDate']) ? (int)substr($p['releaseDate'], 0, 4) : 0,
                'trajanje' => isset($p['trackTimeMillis']) ? round($p['trackTimeMillis'] / 1000) : 0,
                'ocjena'   => 0,
                'cover'    => isset($p['artworkUrl100']) ? str_replace('100x100bb', '600x600bb', $p['artworkUrl100']) : '',
                'opis'     => 'Podaci su dohvaćeni putem iTunes Search API-ja.'
            ];
        }

        return $rezultati;
}