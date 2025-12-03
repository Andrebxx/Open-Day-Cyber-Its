<?php
include 'password.php';
session_start();

// Recupera il numero totale di livelli visibili
$totalLivelliResult = $myDB->query("SELECT COUNT(*) as tot FROM Livelli WHERE visibile = 1");
$totalLivelli = 1;
if ($totalLivelliResult && $row = $totalLivelliResult->fetch_assoc()) {
    $totalLivelli = max(1, intval($row['tot']));
}

// --- BLOCCO AJAX PRIMA DI OGNI OUTPUT HTML ---
if (isset($_POST['set_livello']) && isset($_SESSION['teamName']) && $_SESSION['teamName'] === 'admin') {
    $nuovoLivello = max(1, min($totalLivelli, intval($_POST['set_livello']))); // Limita tra 1 e totale
    $sql = "UPDATE Configurazione SET valore = '$nuovoLivello' WHERE chiave = 'livello_spiegazione'";
    $myDB->query($sql);
    echo json_encode(['success' => true]);
    exit;
}

if (isset($_POST['set_fine']) && isset($_SESSION['teamName']) && $_SESSION['teamName'] === 'admin') {
    $sql = "UPDATE Configurazione SET valore = 1 WHERE chiave = 'fine_generale'";
    $myDB->query($sql);
    echo json_encode(['success' => true]);
    exit;
}

if (isset($_GET['get_livello'])) {
    // Recupera tutti gli ID dei livelli visibili in ordine
    $livelliVisibili = [];
    $resultVisibili = $myDB->query("SELECT id FROM Livelli WHERE visibile = 1 ORDER BY punteggioL ASC, id ASC");
    if ($resultVisibili) {
        while ($row = $resultVisibili->fetch_assoc()) {
            $livelliVisibili[] = intval($row['id']);
        }
    }
    $totalLivelli = count($livelliVisibili);
    
    // Recupera l'indice corrente (1-based)
    $sql = "SELECT valore FROM Configurazione WHERE chiave = 'livello_spiegazione'";
    $result = $myDB->query($sql);
    $indiceCorrente = 1;
    if ($result && $row = $result->fetch_assoc()) {
        $indiceCorrente = max(1, min($totalLivelli, intval($row['valore'])));
    }
    
    // Recupera l'ID del livello da mostrare
    $livelloId = $totalLivelli > 0 ? $livelliVisibili[$indiceCorrente - 1] : 1;
    
    $stmt = $myDB->prepare("SELECT titolo, descrizione FROM Livelli WHERE id = ? AND visibile = 1");
    $stmt->bind_param("i", $livelloId);
    $stmt->execute();
    $result2 = $stmt->get_result();
    $titolo = $descrizione = '';
    if ($result2 && $row2 = $result2->fetch_assoc()) {
        $titolo = $row2['titolo'];
        $descrizione = $row2['descrizione'];
    }
    $stmt->close();
    
    echo json_encode([
        'livello' => $indiceCorrente,
        'titolo' => $titolo,
        'descrizione' => $descrizione,
        'totalLivelli' => $totalLivelli
    ]);
    exit;
}

if (isset($_GET['check_fine'])) {
    $sql = "SELECT valore FROM Configurazione WHERE chiave = 'fine_generale'";
    $result = $myDB->query($sql);
    $fine = 0;
    if ($result && $row = $result->fetch_assoc()) {
        $fine = intval($row['valore']);
    }
    echo json_encode(['fine' => $fine === 1]);
    exit;
}

// SOLO ORA includi header.php e il resto dell'HTML
include 'header.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Spiegazione Livelli</title>
    <link rel="stylesheet" href="stile.css">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f7fafd;
            margin: 0;
            padding: 0;
        }
        .spiegazione-box {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(44,62,80,0.10);
            padding: 32px 32px 24px 32px;
            max-width: 600px;
            margin: 48px auto 0 auto;
            text-align: center;
        }
        #titolo-livello {
            color: #1976d2;
            font-size: 2em;
            margin-bottom: 12px;
        }
        #descrizione-livello {
            color: #0d4470;
            font-size: 1.05em;
            margin: 24px 0 20px 0;
            background: linear-gradient(135deg,#f5faff 0%, #f0f7fc 100%);
            border: 1px solid #c9e3f7;
            border-radius: 16px;
            padding: 20px 20px 16px 20px;
            line-height: 1.4em;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 100%;
            box-sizing: border-box;
        }
        #descrizione-livello p { margin:0; }
        #descrizione-livello p + p { margin-top:4px; }
        .encoded-block {
            font-family: "Courier New", monospace;
            font-size: 0.82em;
            background:#fff;
            padding:10px 12px;
            border:1px dashed #90caf9;
            border-radius:12px;
            word-break: break-all;
            overflow-wrap: anywhere;
            letter-spacing:0.5px;
            box-shadow: inset 0 0 0 1px #e3f2fd;
        }
        .encoded-block:hover { background:#f8fcff; }
        .copy-btn {
            align-self:flex-end;
            background:#1976d2;
            color:#fff;
            border:none;
            padding:6px 10px;
            border-radius:6px;
            font-size:0.7em;
            cursor:pointer;
            display:inline-flex;
            gap:6px;
            align-items:center;
        }
        .copy-btn:hover { background:#1565c0; }
        .livello-num {
            font-size: 1.1em;
            color: #1565c0;
            margin-bottom: 24px;
            display: block;
        }
        .admin-btn {
            margin: 8px 10px 0 10px;
            padding: 10px 24px;
            font-size: 1em;
            font-weight: bold;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #1976d2 60%, #e53935 100%);
            color: #fff;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(25, 118, 210, 0.10);
            transition: background 0.2s, box-shadow 0.2s;
        }
        .admin-btn:hover {
            background: linear-gradient(135deg, #1565c0 60%, #b71c1c 100%);
            box-shadow: 0 4px 16px rgba(25, 118, 210, 0.18);
        }
        .btn {
            border: none;
            border-radius: 8px;
            color: #fff;
            font-size: 1em;
            font-weight: bold;
            padding: 10px 24px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(44,62,80,0.10);
            transition: background 0.2s, box-shadow 0.2s;
        }
        .btn:hover {
            opacity: 0.92;
            box-shadow: 0 4px 16px rgba(44,62,80,0.18);
        }
        @media (max-width: 700px) {
            .spiegazione-box {
                padding: 18px 6vw 16px 6vw;
                max-width: 98vw;
            }
            #titolo-livello { font-size: 1.3em; }
        }
    </style>
</head>
<body>
    <div class="spiegazione-box">
        <h2 id="titolo-livello"></h2>
    <div id="descrizione-livello"></div>
        <span class="livello-num">Livello attuale: <span id="numero-livello"></span></span>
        <?php if (isset($_SESSION['teamName']) && $_SESSION['teamName'] === 'admin'): ?>
            <button class="admin-btn" onclick="cambiaLivello(-1)">Livello precedente</button>
            <button class="admin-btn" onclick="cambiaLivello(1)">Livello successivo</button>
            <div class="admin-link" style="margin-top:24px; display: flex; justify-content: center; gap: 16px; flex-wrap: wrap;">
                <button type="button" class="btn"
                    style="background: linear-gradient(90deg,#ff7043 60%,#ffa726 100%);"
                    onclick="window.location.href='admin.php'">
                    🛠️ Torna ad Admin
                </button>
                <button type="button" class="btn"
                    style="background: linear-gradient(90deg,#d32f2f 60%,#ff5252 100%);"
                    onclick="setFineGenerale()">
                    🏁 Fine
                </button>
            </div>
        <?php endif; ?>
    </div>
    <script>
    let livelloCorrente = null;
    let totalLivelli = 6; // default, verrà aggiornato dalla chiamata AJAX

    function aggiornaLivello() {
        fetch('spiegazione.php?get_livello=1')
            .then(response => response.json())
            .then(data => {
                livelloCorrente = data.livello;
                totalLivelli = data.totalLivelli || 1;
                document.getElementById('numero-livello').textContent = data.livello;
                document.getElementById('titolo-livello').textContent = data.titolo;
                // Costruisce markup formattato per descrizione con blocchi encoded
                const container = document.getElementById('descrizione-livello');
                const raw = data.descrizione || '';
                const lines = raw.split(/\r?\n/);
                let encoded = [];
                const escapeHTML = s => s.replace(/[&<>\"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
                let html = '';
                lines.forEach(line => {
                    const t = line.trim();
                    if (!t) return;
                    if (t.length > 60 && !/\s/.test(t)) {
                        encoded.push(escapeHTML(t));
                    } else {
                        html += '<p>'+ escapeHTML(t) +'</p>';
                    }
                });
                encoded.forEach(enc => { html += '<div class="encoded-block" data-encoded="1">'+ enc +'</div>'; });
                if (encoded.length) html += '<button type="button" class="copy-btn" onclick="copyEncodedBlocks()">📋 Copia blocco</button>';
                container.innerHTML = html || '<p style="opacity:0.6;">(nessuna descrizione)</p>';
            })
            .catch(error => {
                console.error("Errore AJAX:", error);
                document.getElementById('titolo-livello').textContent = "Errore nel caricamento";
                document.getElementById('descrizione-livello').textContent = "";
                document.getElementById('numero-livello').textContent = "";
            });
    }

    function cambiaLivello(delta) {
        const nuovoLivello = Math.max(1, Math.min(totalLivelli, (livelloCorrente || 1) + delta));
        fetch('spiegazione.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'set_livello=' + nuovoLivello
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) aggiornaLivello();
        });
    }

    function setFineGenerale() {
        fetch('spiegazione.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'set_fine=1'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'fine.php';
            }
        });
    }

    function checkFineGenerale() {
        fetch('spiegazione.php?check_fine=1')
            .then(response => response.json())
            .then(data => {
                if (data.fine) {
                    window.location.href = 'fine.php';
                }
            });
    }

    setInterval(aggiornaLivello, 2000);
    setInterval(checkFineGenerale, 2000);
    window.onload = aggiornaLivello;

    function copyEncodedBlocks() {
        const blocks = document.querySelectorAll('#descrizione-livello .encoded-block');
        let text = '';
        blocks.forEach(b => { const t = b.textContent.trim(); if (t) text += (text?'\n':'') + t; });
        if (!text) return;
        navigator.clipboard.writeText(text).then(() => {
            const btn = document.querySelector('#descrizione-livello .copy-btn');
            if (btn) {
                const old = btn.textContent; btn.textContent = '✅ Copiato';
                setTimeout(() => btn.textContent = old, 1500);
            }
        }).catch(()=> alert('Impossibile copiare, copia manualmente.'));
    }
    </script>
</body>
</html>