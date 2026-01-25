<?php
declare(strict_types=1);

// XML fail, millest API loeb ja kuhu import kirjutab.
$xmlFile = __DIR__ . '/XML/eksamid.xml';

// Ühtne JSON vastus igale API tegevusele.
function respondJson(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Laeb XML faili või tagastab 404 veateate.
function loadXml(string $xmlFile): DOMDocument
{
    if (!file_exists($xmlFile)) {
        respondJson(['error' => 'XML-faili ei leitud!'], 404);
    }

    $xml = new DOMDocument();
    $xml->load($xmlFile);
    return $xml;
}

// XML -> PHP massiiv (rekursiivselt).
function xmlToArray(DOMNode $xmlNode)
{
    $result = [];
    if ($xmlNode->hasAttributes()) {
        foreach ($xmlNode->attributes as $attr) {
            $result['@attributes'][$attr->name] = $attr->value;
        }
    }

    foreach ($xmlNode->childNodes as $node) {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->textContent);
            if ($text !== '') {
                if (empty($result)) {
                    return $text;
                }
                $result['@value'] = $text;
            }
        } elseif ($node->nodeType === XML_ELEMENT_NODE) {
            $child = xmlToArray($node);
            $nodeName = $node->nodeName;

            if (isset($result[$nodeName])) {
                if (!is_array($result[$nodeName]) || !array_key_exists(0, $result[$nodeName])) {
                    $result[$nodeName] = [$result[$nodeName]];
                }
                $result[$nodeName][] = $child;
            } else {
                $result[$nodeName] = $child;
            }
        }
    }

    return $result;
}

// PHP massiiv -> XML string (rekursiivselt).
function arrayToXml($data, string $rootElement = 'root', int $level = 0): string
{
    $indent = str_repeat('    ', $level);
    $xml = '';

    if (is_array($data) && array_keys($data) === range(0, count($data) - 1)) {
        foreach ($data as $subValue) {
            $xml .= arrayToXml($subValue, $rootElement, $level);
        }
        return $xml;
    }

    $attributes = '';
    if (is_array($data) && isset($data['@attributes'])) {
        foreach ($data['@attributes'] as $attrKey => $attrValue) {
            $attributes .= ' ' . $attrKey . '="' . htmlspecialchars($attrValue) . '"';
        }
        unset($data['@attributes']);
    }

    if (is_array($data)) {
        $xml .= "{$indent}<{$rootElement}{$attributes}>\n";
        foreach ($data as $key => $value) {
            $xml .= arrayToXml($value, $key, $level + 1);
        }
        $xml .= "{$indent}</{$rootElement}>\n";
    } else {
        $xml .= "{$indent}<{$rootElement}{$attributes}>" . htmlspecialchars((string) $data) . "</{$rootElement}>\n";
    }

    return $xml;
}

// Võtab lihtsa elemendi väärtuse.
function getElementValue(DOMElement $element, string $tagName): string
{
    $node = $element->getElementsByTagName($tagName)->item(0);
    return $node ? trim($node->nodeValue) : '';
}

// Võtab väärtuse XPathiga (kasutame nested nimesid).
function getNestedValue(DOMElement $element, string $path): string
{
    $xpath = new DOMXPath($element->ownerDocument);
    $value = $xpath->evaluate('string(' . $path . ')', $element);
    return trim((string) $value);
}

// action määrab, kas tagastame tabeli JSONi, ekspordi või impordi.
$action = $_GET['action'] ?? 'table';

// JSON export: loeb XML, teisendab JSONiks ja väljastab faili.
if ($action === 'export') {
    $xml = loadXml($xmlFile);
    $xmlArray = xmlToArray($xml->documentElement);
    $jsonData = json_encode($xmlArray, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    if ($jsonData === false) {
        respondJson(['error' => 'JSON loomine ebaõnnestus.'], 500);
    }

    $jsonFile = __DIR__ . '/eksamid.json';
    file_put_contents($jsonFile, $jsonData);

    header('Content-Description: File Transfer');
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="eksamid.json"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . strlen($jsonData));
    echo $jsonData;
    exit;
}

// XML import: võtab JSONi ja kirjutab XML faili.
if ($action === 'import') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respondJson(['error' => 'POST päring on nõutud.'], 405);
    }

    // JSON saab tulla failina või raw body-na.
    $jsonContent = '';
    if (!empty($_FILES['jsonFile']['tmp_name'])) {
        $jsonContent = file_get_contents($_FILES['jsonFile']['tmp_name']);
    } else {
        $jsonContent = file_get_contents('php://input');
    }

    if ($jsonContent === '' || $jsonContent === false) {
        respondJson(['error' => 'JSON sisu ei leitud.'], 400);
    }

    $arrayData = json_decode($jsonContent, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        respondJson(['error' => 'Viga: vale JSON.'], 400);
    }

    // Lubame, et JSON juur võib olla kas "eksamid" või kohe "eksam".
    if (isset($arrayData['eksamid']['eksam'])) {
        $arrayData = $arrayData['eksamid'];
    }

    if (!isset($arrayData['eksam'])) {
        respondJson(['error' => 'JSON-is puudub eksamite nimekiri.'], 422);
    }

    // Koostame XML standardse struktuuriga.
    $xmlData = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<eksamid>\n";
    $xmlData .= arrayToXml($arrayData['eksam'], 'eksam', 1);
    $xmlData .= "</eksamid>\n";

    file_put_contents($xmlFile, $xmlData);

    respondJson(['status' => 'success', 'message' => 'Fail eksamid.xml edukalt uuendatud!']);
}

// Tabeli API: loeme XMLi ja filtreerime/sorteerime.
$xml = loadXml($xmlFile);

$searchName = $_GET['name'] ?? '';
$filterDate = $_GET['date'] ?? '';
$sortColumnRaw = $_GET['sort'] ?? 'id';
$sortOrder = $_GET['order'] ?? 'asc';

// Kaardistame võimalikud sort parameetrid väljadele.
$sortMap = [
    'id' => 'id',
    'eksamiaeg' => 'eksamiaeg',
    'koht' => 'koht',
    'eksamineerijanimi' => 'eksamineerijanimi',
    'opilanenimi' => 'opilanenimi',
    'kestvus' => 'kestvus',
    'email' => 'email',
    'nimi/eksamineerijanimi' => 'eksamineerijanimi',
    'nimi/opilanenimi' => 'opilanenimi',
];

$sortKey = $sortMap[$sortColumnRaw] ?? 'id';
$sortOrder = strtolower($sortOrder) === 'desc' ? 'desc' : 'asc';

// Filtreerime eksamid otsingu ja kuupäeva järgi.
$exams = [];
foreach ($xml->getElementsByTagName('eksam') as $eksam) {
    $examinerName = getNestedValue($eksam, 'nimi/eksamineerijanimi');
    $studentName = getNestedValue($eksam, 'nimi/opilanenimi');
    $examDate = getElementValue($eksam, 'eksamiaeg');

    $matchesName = $searchName === '' || mb_stripos($examinerName, $searchName) !== false || mb_stripos($studentName, $searchName) !== false;
    $matchesDate = $filterDate === '' || strpos($examDate, $filterDate) !== false;

    if (!$matchesName || !$matchesDate) {
        continue;
    }

    $exams[] = [
        'id' => getElementValue($eksam, 'id'),
        'eksamiaeg' => $examDate,
        'koht' => getElementValue($eksam, 'koht'),
        'eksamineerijanimi' => $examinerName,
        'opilanenimi' => $studentName,
        'kestvus' => getElementValue($eksam, 'kestvus'),
        'email' => $eksam->getAttribute('email'),
    ];
}

// Numbrilised väljad sortimiseks.
$numericFields = ['id', 'kestvus'];
usort($exams, function (array $a, array $b) use ($sortKey, $sortOrder, $numericFields): int {
    $aValue = $a[$sortKey] ?? '';
    $bValue = $b[$sortKey] ?? '';

    if (in_array($sortKey, $numericFields, true)) {
        $aValue = (float) $aValue;
        $bValue = (float) $bValue;
    } else {
        $aValue = mb_strtolower((string) $aValue);
        $bValue = mb_strtolower((string) $bValue);
    }

    if ($aValue === $bValue) {
        return 0;
    }

    if ($sortOrder === 'asc') {
        return ($aValue < $bValue) ? -1 : 1;
    }

    return ($aValue > $bValue) ? -1 : 1;
});

respondJson([
    'data' => $exams,
    'sort' => $sortKey,
    'order' => $sortOrder,
    'filters' => [
        'name' => $searchName,
        'date' => $filterDate,
    ],
]);
