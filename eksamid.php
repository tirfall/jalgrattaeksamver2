<?php
//XML fail kus on andmed
$xml = new DOMDocument;
$xml->load('XML/eksamid.xml'); 

//otsingu ja filtri andmed vormist
$searchName = isset($_POST['name']) ? $_POST['name'] : '';
$filterDate = isset($_POST['date']) ? $_POST['date'] : '';
// Sorteerimise parameetrid
$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : 'id'; 
$sortOrder = isset($_GET['order']) ? $_GET['order'] : 'asc'; 

//filtreeritud XML
$filteredXml = new DOMDocument;
$filteredXml->appendChild($filteredXml->createElement('eksamid'));

foreach ($xml->getElementsByTagName('eksam') as $eksam) {
    //nimed ja aeg
    $examinerNode = $eksam->getElementsByTagName('eksamineerijanimi')->item(0);
    $studentNode = $eksam->getElementsByTagName('opilanenimi')->item(0);
    $dateNode = $eksam->getElementsByTagName('eksamiaeg')->item(0);

    //kui element puudub, siis on tuhjaks
    $examinerName = $examinerNode ? $examinerNode->nodeValue : '';
    $studentName = $studentNode ? $studentNode->nodeValue : '';
    $examDate = $dateNode ? $dateNode->nodeValue : '';

    //kas nimi ja kuupaev on oige
    if ((empty($searchName) || stripos($examinerName, $searchName) !== false || stripos($studentName, $searchName) !== false) &&
        (empty($filterDate) || strpos($examDate, $filterDate) !== false)) {
        $filteredXml->documentElement->appendChild($filteredXml->importNode($eksam, true));
    }
}

//filtreeritud XML
$xpath = new DOMXPath($filteredXml);
$sortedXml = new DOMDocument;
$sortedXml->appendChild($sortedXml->createElement('eksamid'));

$nodes = $xpath->query('/eksamid/eksam');
$sortedArray = [];

foreach ($nodes as $node) {
    $sortedArray[] = $node;
}
// Sorteerin massiivi
usort($sortedArray, function ($a, $b) use ($sortColumn, $sortOrder) {
    $aNode = $a->getElementsByTagName($sortColumn)->item(0);
    $bNode = $b->getElementsByTagName($sortColumn)->item(0);

    $aValue = $aNode ? $aNode->nodeValue : '';
    $bValue = $bNode ? $bNode->nodeValue : '';

    if ($aValue == $bValue) {
        return 0; // Equal
    }

    if ($sortOrder === 'asc') {
        return ($aValue < $bValue) ? -1 : 1; 
    } else {
        return ($aValue > $bValue) ? -1 : 1; 
    }
});
// Lisan sorteeritud eksamid XML
foreach ($sortedArray as $node) {
    $sortedXml->documentElement->appendChild($sortedXml->importNode($node, true));
}

// XSLT
$xslt = new DOMDocument;
$xslt->load('XML/eksamid.xslt'); 

$proc = new XSLTProcessor;
$proc->importStylesheet($xslt); 

$html = $proc->transformToXML($sortedXml);

header('Content-Type: text/html; charset=UTF-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Details</title>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
        $(function() {
            $("#date").datepicker({
                dateFormat: 'yy-mm-dd' 
            });
        });
    </script>
    <script>
        $(document).ready(function(){
            $(".codeshowbut").click(function(){
                $(".codeshow").slideToggle("slow");
            });
        });

    </script>
    <style>
        .codeshowbut{
            bgcolor="Red"
        }
    </style>
</head>
<body>
<h1>Exam detailid</h1>
<form method="POST">
    <div>
        <label for="name">Otsi nime järgi:</label>
        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($searchName); ?>" placeholder="Sisestage nimi...">
        <button type="submit">Otsi</button>
    </div>
    <div style="margin-top: 1%">
        <label for="date">Filtreeri kuupäeva järgi:</label>
        <input type="text" id="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>" placeholder="Valige kuupäev...">
        <button type="submit">Otsi</button>
    </div>
</form>

<div>
    <table>
        <thead>
        </thead>
        <tbody>
        <?php
        if ($html) {
            echo $html;
        } else {
            echo "<p>Tulemusi ei leitud.</p>";
        }
        ?>
        </tbody>
    </table>
</div>
<button class="codeshowbut">Näita koodi</button>
<pre class="codeshow" class="brush: php" style="display:none">
<h1>Eksamid.php</h1>
<?php
highlight_string(file_get_contents(__FILE__));
?>
</pre>

<pre class="codeshow" class="brush: php" style="display:none">
<h1>ExportToJSON.php</h1>
<?php
highlight_string(file_get_contents("ExportToJSON.php"));
?>
</pre>

<pre class="codeshow" class="brush: php" style="display:none">
<h1>ImportToXml.php</h1>
<?php
highlight_string(file_get_contents("ImportToXml.php"));
?>
</pre>
</body>
</html>