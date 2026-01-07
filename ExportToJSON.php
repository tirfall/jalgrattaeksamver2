<?php
$xmlFile = 'XML/eksamid.xml'; 
//kas sealon XML?
if (!file_exists($xmlFile)) {
    die("XML-faili ei leitud!");
}

$xml = new DOMDocument();
$xml->load($xmlFile);

//teisendamiseks massiiviks
function xmlToArray($xmlNode) {
    //salvestan
    $result = [];
    //vaatan attr
    if ($xmlNode->hasAttributes()) {
        foreach ($xmlNode->attributes as $attr) {
            $result['@attributes'][$attr->name] = $attr->value;
        }
    }
    /*
    Käin läbi kõik XML elemendi alamnode'id.
    Kui node on tekst, salvestan selle väärtuse.
    Kui node on XML element, töötlen seda rekursiivselt.
    Kui sama nimega elemente on mitu, panen need massiivi.
    Nii saan XML struktuuri muuta PHP massiiviks.
    */
    foreach ($xmlNode->childNodes as $node) {
        if ($node->nodeType == XML_TEXT_NODE) {
            $text = trim($node->textContent);
            if ($text !== '') {
                if (empty($result)) {
                    return $text;
                }
                $result['@value'] = $text;
            }
        } elseif ($node->nodeType == XML_ELEMENT_NODE) {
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
//XMl -> PHP massiv
$xmlArray = xmlToArray($xml->documentElement);
//massiiv -> JSON
$jsonData = json_encode($xmlArray, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

$jsonFile = 'eksamid.json';
file_put_contents($jsonFile, $jsonData);

// Kontrollin, kas JSON fail loodi
if (file_exists($jsonFile)) {
    // Saadan faili alla laadimiseks
    header('Content-Description: File Transfer');
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . basename($jsonFile) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($jsonFile));
    readfile($jsonFile);
    exit;
} else {
    echo "JSON-faili ei leitud.";
}
