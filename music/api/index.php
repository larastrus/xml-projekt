<?php
    require_once __DIR__ . '/../includes/functions.php';

    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

    $format = $_GET['format'] ?? 'xml';
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $method = $_SERVER['REQUEST_METHOD'];

    function jsonOdgovor(array $data, int $status=200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    function xmlOdgovor(array $data, int $status=200): void {
        http_response_code($status);
        header('Content-Type: application/xml; charset=UTF-8');
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $root = $dom->createElement('odgovor');
        $dom->appendChild($root);
        $root->appendChild($dom->createElement('status', (string)$status));
        if (isset($data['greska'])) $root->appendChild($dom->createElement('greska', $data['greska']));
        if (isset($data['poruka'])) $root->appendChild($dom->createElement('poruka', $data['poruka']));
        if (isset($data['id'])) $root->appendChild($dom->createElement('id', (string)$data['id']));
        if (isset($data['ukupno'])) $root->appendChild($dom->createElement('ukupno', (string)$data['ukupno']));
        if (isset($data['pjesma'])) dodajPjesmuXML($dom, $root, $data['pjesma']);
        if (isset($data['pjesme'])) {
            $list = $dom->createElement('pjesme');
            $root->appendChild($list);
            foreach ($data['pjesme'] as $p) dodajPjesmuXML($dom, $list, $p);
        }
        echo $dom->saveXML();
    }

    function dodajPjesmuXML(DOMDocument $dom, DOMNode $parent, array $p): void {
        $el = $dom->createElement('pjesma');
        $el->setAttribute('id', (string)$p['id']);
        $parent->appendChild($el);
        foreach (['naslov','izvodjac','album','zanr','godina','trajanje','ocjena','cover','opis'] as $polje) {
            $child = $dom->createElement($polje);
            $child->appendChild($dom->createTextNode((string)($p[$polje] ?? '')));
            $el->appendChild($child);
        }
    }

    function odgovor(array $data, int $status=200): void {
        global $format;
        $format === 'json' ? jsonOdgovor($data, $status) : xmlOdgovor($data, $status);
    }

    switch ($method) {
        case 'GET':
            if ($id) {
                $p = dohvatiPjesmuPoId($id);
                $p ? odgovor(['pjesma'=>$p], 200) : odgovor(['greska'=>'Pjesma nije pronađena.'], 404);
            } elseif (!empty($_GET['pretraga'])) {
                $rez = pretraga($_GET['pretraga']);
                odgovor(['ukupno'=>count($rez), 'pjesme'=>$rez], 200);
            } else {
                $sve = dohvatiSvePjesme();
                odgovor(['ukupno'=>count($sve), 'pjesme'=>$sve], 200);
            }
            break;
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $idNovi = dodajPjesmu($data);
            odgovor(['poruka'=>'Pjesma je uspješno dodana.', 'id'=>$idNovi], 201);
            break;
        case 'PUT':
            if (!$id) { odgovor(['greska'=>'ID je obavezan.'], 400); break; }
            $data = json_decode(file_get_contents('php://input'), true) ?: [];
            azurirajPjesmu($id, $data) ? odgovor(['poruka'=>'Pjesma je ažurirana.'], 200) : odgovor(['greska'=>'Pjesma nije pronađena.'], 404);
            break;
        case 'DELETE':
            if (!$id) { odgovor(['greska'=>'ID je obavezan.'], 400); break; }
            obrisiPjesmu($id) ? odgovor(['poruka'=>'Pjesma je obrisana.'], 200) : odgovor(['greska'=>'Pjesma nije pronađena.'], 404);
            break;
        default:
            odgovor(['greska'=>'Metoda nije podržana.'], 405);
    }
?>