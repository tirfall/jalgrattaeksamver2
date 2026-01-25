<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="et">
<head>
    <meta charset="UTF-8">
    <title>Exam detailid</title>
    <link rel="stylesheet" href="style.css">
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
</head>
<body>
<h1>Exam detailid</h1>

<!-- Filtri vorm hoiab valitud väärtusi URL-is ja API päringus. -->
<form id="filter-form" method="GET">
    <div>
        <label for="name">Otsi nime järgi:</label>
        <input type="text" id="name" name="name" placeholder="Sisestage nimi...">
        <button type="submit">Otsi</button>
    </div>
    <div style="margin-top: 1%">
        <label for="date">Filtreeri kuupäeva järgi:</label>
        <input type="text" id="date" name="date" placeholder="Valige kuupäev...">
        <button type="submit">Otsi</button>
    </div>
    <input type="hidden" id="sort" name="sort" value="id">
    <input type="hidden" id="order" name="order" value="asc">
</form>

<!-- Eksport ja import on seotud API endpointidega. -->
<a class="export-button" href="api.php?action=export">Export to JSON</a>
<a class="export-button" href="ImportToXml.php">Import to XML</a>

<table>
    <thead>
    <tr>
        <th><a href="#" data-sort="id">ID</a></th>
        <th><a href="#" data-sort="eksamiaeg">Exam aeg</a></th>
        <th><a href="#" data-sort="koht">Koht</a></th>
        <th><a href="#" data-sort="eksamineerijanimi">Eksamineerija nimi</a></th>
        <th><a href="#" data-sort="opilanenimi">Opilane nimi</a></th>
        <th><a href="#" data-sort="kestvus">Kestvus (tunnid)</a></th>
        <th><a href="#" data-sort="email">Email</a></th>
    </tr>
    </thead>
    <tbody id="exam-table-body"></tbody>
</table>

<p id="no-results" style="display:none;">Tulemusi ei leitud.</p>

<button class="codeshowbut">Näita koodi</button>
<pre class="codeshow" style="display:none">
<h1>Eksamid.php</h1>
<?php
highlight_string(file_get_contents(__FILE__));
?>
</pre>

<pre class="codeshow" style="display:none">
<h1>api.php</h1>
<?php
highlight_string(file_get_contents("api.php"));
?>
</pre>

<pre class="codeshow" style="display:none">
<h1>ImportToXml.php</h1>
<?php
highlight_string(file_get_contents("ImportToXml.php"));
?>
</pre>

<script>
    // Loeme olemasolevad query parameetrid, et taastada filter/sort.
    const params = new URLSearchParams(window.location.search);
    const nameInput = document.getElementById('name');
    const dateInput = document.getElementById('date');
    const sortInput = document.getElementById('sort');
    const orderInput = document.getElementById('order');
    const tableBody = document.getElementById('exam-table-body');
    const noResults = document.getElementById('no-results');

    // Täidame vormi väärtused URL-ist.
    function updateFormFromParams() {
        nameInput.value = params.get('name') || '';
        dateInput.value = params.get('date') || '';
        sortInput.value = params.get('sort') || 'id';
        orderInput.value = params.get('order') || 'asc';
    }

    // Koostame API URL-i vastavalt filtreerimisele ja sortimisele.
    function buildApiUrl() {
        const apiParams = new URLSearchParams();
        apiParams.set('action', 'table');
        apiParams.set('name', nameInput.value);
        apiParams.set('date', dateInput.value);
        apiParams.set('sort', sortInput.value);
        apiParams.set('order', orderInput.value);
        return `api.php?${apiParams.toString()}`;
    }

    // Renderdame API-st saadud read tabelisse.
    function renderTable(rows) {
        tableBody.innerHTML = '';
        if (!rows.length) {
            noResults.style.display = 'block';
            return;
        }

        noResults.style.display = 'none';
        rows.forEach(row => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${row.id}</td>
                <td>${row.eksamiaeg}</td>
                <td>${row.koht}</td>
                <td>${row.eksamineerijanimi}</td>
                <td>${row.opilanenimi}</td>
                <td>${row.kestvus}</td>
                <td>${row.email}</td>
            `;
            tableBody.appendChild(tr);
        });
    }

    // Kutsume API-t ja uuendame tabeli.
    async function fetchTable() {
        const response = await fetch(buildApiUrl());
        if (!response.ok) {
            noResults.style.display = 'block';
            noResults.textContent = 'API päring ebaõnnestus.';
            return;
        }
        const data = await response.json();
        renderTable(data.data || []);
    }

    // Sortimise lingid: vahetame sort/order ja laadime uuesti.
    document.querySelectorAll('th a[data-sort]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            const selectedSort = link.getAttribute('data-sort');
            const currentSort = sortInput.value;
            const currentOrder = orderInput.value;
            if (selectedSort === currentSort) {
                orderInput.value = currentOrder === 'asc' ? 'desc' : 'asc';
            } else {
                sortInput.value = selectedSort;
                orderInput.value = 'asc';
            }
            params.set('sort', sortInput.value);
            params.set('order', orderInput.value);
            params.set('name', nameInput.value);
            params.set('date', dateInput.value);
            window.history.replaceState({}, '', `${window.location.pathname}?${params.toString()}`);
            fetchTable();
        });
    });

    // Filtri submit teeb API päringu ja uuendab URL-i.
    document.getElementById('filter-form').addEventListener('submit', event => {
        event.preventDefault();
        params.set('name', nameInput.value);
        params.set('date', dateInput.value);
        params.set('sort', sortInput.value);
        params.set('order', orderInput.value);
        window.history.replaceState({}, '', `${window.location.pathname}?${params.toString()}`);
        fetchTable();
    });

    // Näita/peida koodi blokk.
    $(document).ready(function(){
        $(".codeshowbut").click(function(){
            $(".codeshow").slideToggle("slow");
        });
    });

    // Esmane renderdus.
    updateFormFromParams();
    fetchTable();
</script>
</body>
</html>
