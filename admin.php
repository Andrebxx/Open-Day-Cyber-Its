<?php
include 'password.php';
session_start();

// Solo l'admin può accedere (supponiamo che il nome squadra admin sia "admin")
if (!isset($_SESSION['teamName']) || $_SESSION['teamName'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Controlla lo stato del gioco
$giocoAvviato = false;
$sql = "SELECT valore FROM Configurazione WHERE chiave = 'gioco_avviato'";
$result = $myDB->query($sql);
if ($result && $row = $result->fetch_assoc()) {
    $giocoAvviato = ($row['valore'] == '1');
}

// Avvia il gioco se richiesto e non già avviato
if (isset($_POST['avvia_gioco']) && !$giocoAvviato) {
    // Prendi la durata dal form
    $durata = isset($_POST['durata_gioco']) ? intval($_POST['durata_gioco']) : 60;
    // Salva inizio_gioco e durata_gioco nella tabella Configurazione
    $oraInizio = date('Y-m-d H:i:s');
    // Aggiorna o inserisci i valori
    $myDB->query("UPDATE Configurazione SET valore = '1' WHERE chiave = 'gioco_avviato'");
    $myDB->query("UPDATE Configurazione SET valore = '$oraInizio' WHERE chiave = 'inizio_gioco'");
    $myDB->query("UPDATE Configurazione SET valore = '$durata' WHERE chiave = 'durata_gioco'");
    // Se non esistono, inseriscili
    $myDB->query("INSERT IGNORE INTO Configurazione (chiave, valore) VALUES ('inizio_gioco', '$oraInizio')");
    $myDB->query("INSERT IGNORE INTO Configurazione (chiave, valore) VALUES ('durata_gioco', '$durata')");
    $giocoAvviato = true;
}

// Aggiungi una nuova squadra
if (isset($_POST['add_team'])) {
    // Non permettere modifiche se il gioco è avviato
    if ($giocoAvviato) {
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
        header("Location: $redirect");
        exit();
    }

    $nome = trim($_POST['nome']);
    $passwd = trim($_POST['passwd']);
    if ($nome && $passwd) {
        $stmt = $myDB->prepare("INSERT INTO Squadra (nome, passwd, punti, test_finito) VALUES (?, ?, ?, ?)");
        $punti = 0; // Imposta un valore iniziale per punti
        $fin=0; 
        $stmt->bind_param("ssii", $nome, $passwd, $punti, $fin);
        $stmt->execute();
        $stmt->close();
    }
}

// Elimina una squadra se richiesto
if (isset($_POST['delete_team']) && isset($_POST['team_to_delete'])) {
    // Non permettere modifiche se il gioco è avviato
    if ($giocoAvviato) {
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
        header("Location: $redirect");
        exit();
    }

    $teamToDelete = trim($_POST['team_to_delete']);
    if ($teamToDelete && $teamToDelete !== 'admin') { // Non permettere di eliminare admin
        $stmt = $myDB->prepare("DELETE FROM Squadra WHERE nome = ?");
        $stmt->bind_param("s", $teamToDelete);
        $stmt->execute();
        $stmt->close();
    }
}

// --- Gestione visibilità sfide (toggle visibile/nascosta) ---
if (isset($_POST['toggle_visibility'])) {
    // Non permettere modifiche se il gioco è avviato
    if ($giocoAvviato) {
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
        header("Location: $redirect");
        exit();
    }

    $level_id = intval($_POST['level_id']);
    $current = intval($_POST['current_visible']);
    $new_value = $current ? 0 : 1; // Toggle: 1 diventa 0, 0 diventa 1
    
    $stmt = $myDB->prepare("UPDATE Livelli SET visibile = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $new_value, $level_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// --- Gestione Livelli (aggiungi / elimina) ---
if (isset($_POST['add_level'])) {
    // Non permettere modifiche se il gioco è avviato
    if ($giocoAvviato) {
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
        header("Location: $redirect");
        exit();
    }

    $titolo = trim($_POST['liv_titolo']);
    $descr = trim($_POST['liv_descr']);
    $punteggio = isset($_POST['liv_points']) ? intval($_POST['liv_points']) : 0;
    $flag = trim($_POST['liv_flag']);
    $visibile = isset($_POST['liv_visibile']) ? 1 : 0; // Checkbox: 1 se selezionato, 0 altrimenti
    
    // Gestione upload file
    $file_nome = '';
    if (isset($_FILES['liv_file']) && $_FILES['liv_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/allegati/';
        $file_tmp = $_FILES['liv_file']['tmp_name'];
        $file_original = basename($_FILES['liv_file']['name']);
        $file_dest = $upload_dir . $file_original;
        
        // Crea la directory se non esiste
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Sposta il file caricato nella cartella allegati
        if (move_uploaded_file($file_tmp, $file_dest)) {
            $file_nome = $file_original;
        }
    }
    
    if ($titolo) {
        $stmt = $myDB->prepare("INSERT INTO Livelli (titolo, descrizione, file_nome, punteggioL, flag, visibile) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sssisi", $titolo, $descr, $file_nome, $punteggio, $flag, $visibile);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

if (isset($_POST['delete_level']) && isset($_POST['level_id'])) {
    // Non permettere modifiche se il gioco è avviato
    if ($giocoAvviato) {
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
        header("Location: $redirect");
        exit();
    }

    $lid = intval($_POST['level_id']);
    if ($lid > 0) {
        $stmt = $myDB->prepare("DELETE FROM Livelli WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $lid);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
// Aggiorna punteggio livello
if (isset($_POST['update_score']) && isset($_POST['level_id']) && isset($_POST['new_points'])) {
    if ($giocoAvviato) { // blocca modifica se gioco attivo
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
        header("Location: $redirect");
        exit();
    }
    $lid = intval($_POST['level_id']);
    $newPoints = max(0, intval($_POST['new_points']));
    if ($lid > 0) {
        $stmt = $myDB->prepare("UPDATE Livelli SET punteggioL = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $newPoints, $lid);
            $stmt->execute();
            $stmt->close();
        }
    }
    $redirect = $_SERVER['PHP_SELF'];
    if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
    header("Location: $redirect");
    exit();
}

// Aggiorna flag livello
if (isset($_POST['update_flag']) && isset($_POST['level_id']) && isset($_POST['new_flag'])) {
    if ($giocoAvviato) { // blocca modifica se gioco attivo
        $redirect = $_SERVER['PHP_SELF'];
        if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
        header("Location: $redirect");
        exit();
    }
    $lid = intval($_POST['level_id']);
    $newFlag = trim($_POST['new_flag']);
    if ($lid > 0) {
        $stmt = $myDB->prepare("UPDATE Livelli SET flag = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $newFlag, $lid);
            $stmt->execute();
            $stmt->close();
        }
    }
    $redirect = $_SERVER['PHP_SELF'];
    if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
    header("Location: $redirect");
    exit();
}

// Mostra risultati: aggiorna la configurazione e reindirizza l'admin ai risultati
if (isset($_POST['mostra_risultati'])) {
    $myDB->query("UPDATE Configurazione SET valore = '1' WHERE chiave = 'mostra_risultati'");
    $myDB->query("INSERT IGNORE INTO Configurazione (chiave, valore) VALUES ('mostra_risultati', '1')");
    header("Location: risultati.php");
    exit();
}

// Mostra risultati: aggiorna la configurazione e reindirizza l'admin ai risultati
if (isset($_POST['mostra_spiegazione'])) {
    $myDB->query("UPDATE Configurazione SET valore = '1' WHERE chiave = 'mostra_spiegazione'");
    $myDB->query("INSERT IGNORE INTO Configurazione (chiave, valore) VALUES ('mostra_spiegazione', '1')");
    header("Location: spiegazione.php");
    exit();
}

// Reset configurazione: svuota la tabella Configurazione e ricarica la pagina
if (isset($_POST['reset_config'])) {
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'gioco_avviato'");
    $myDB->query("UPDATE Configurazione SET valore = '' WHERE chiave = 'inizio_gioco'");
    $myDB->query("UPDATE Configurazione SET valore = '' WHERE chiave = 'durata_gioco'");
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'mostra_risultati'");
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'mostra_spiegazione'");
    $myDB->query("UPDATE Configurazione SET valore = '1' WHERE chiave = 'livello_spiegazione'");
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'fine_generale'");
    $myDB->query("UPDATE Squadra SET test_finito = 0;");
    $myDB->query("UPDATE Squadra SET Tempo_fine = NULL;");

    
    $redirect = $_SERVER['PHP_SELF'];
    if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
    header("Location: $redirect");
    exit();
}

// Reset configurazione: svuota la tabella Configurazione e ricarica la pagina
if (isset($_POST['reset_totale'])) {
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'gioco_avviato'");
    $myDB->query("UPDATE Configurazione SET valore = '' WHERE chiave = 'inizio_gioco'");
    $myDB->query("UPDATE Configurazione SET valore = '' WHERE chiave = 'durata_gioco'");
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'mostra_risultati'");
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'mostra_spiegazione'");
    $myDB->query("UPDATE Configurazione SET valore = '1' WHERE chiave = 'livello_spiegazione'");
    $myDB->query("UPDATE Configurazione SET valore = '0' WHERE chiave = 'fine_generale'");
    $myDB->query("UPDATE Squadra SET test_finito = 0;");
    $myDB->query("UPDATE Squadra SET punti = 0;");
    $myDB->query("DELETE FROM LivelliCompletati;");
    $myDB->query("UPDATE Squadra SET Tempo_fine = NULL;");
    
    $redirect = $_SERVER['PHP_SELF'];
    if (isset($_REQUEST['order'])) $redirect .= '?order=' . urlencode($_REQUEST['order']);
    header("Location: $redirect");
    exit();
}

// Prendi tutte le squadre e i punteggi
$squadre = [];
$result = $myDB->query("SELECT nome, passwd, punti FROM Squadra WHERE nome <> 'admin' ORDER BY punti DESC;");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $squadre[] = $row;
    }
}

// Recupera inizio e durata gioco dalla tabella Configurazione
$inizioGioco = null;
$durataGioco = null;
$res = $myDB->query("SELECT chiave, valore FROM Configurazione WHERE chiave IN ('inizio_gioco', 'durata_gioco')");
while ($row = $res->fetch_assoc()) {
    if ($row['chiave'] === 'inizio_gioco') $inizioGioco = $row['valore'];
    if ($row['chiave'] === 'durata_gioco') $durataGioco = $row['valore'];
}
$timestampFine = null;
if ($inizioGioco && $durataGioco) {
    $timestampFine = strtotime($inizioGioco) + ($durataGioco * 60);
}
// Recupera tutti i livelli per la gestione admin
// Gestione ordinamento sfide (livelli)
// Parametro 'order' può arrivare via GET (selezione) o POST (dai form delle azioni) -> usiamo REQUEST
$order = isset($_REQUEST['order']) ? $_REQUEST['order'] : 'score_asc';
$validOrders = [
    'id_asc'      => 'id ASC',
    'id_desc'     => 'id DESC',
    'title_asc'   => 'titolo ASC',
    'title_desc'  => 'titolo DESC',
    'score_asc'   => 'punteggioL ASC',
    'score_desc'  => 'punteggioL DESC',
    // Ordinamento per visibilità: prima visibili (DESC), oppure prima nascoste (ASC)
    'visible_desc'=> 'visibile DESC, titolo ASC',
    'visible_asc' => 'visibile ASC, titolo ASC'
];
$orderSql = isset($validOrders[$order]) ? $validOrders[$order] : $validOrders['score_asc'];

$livelliAdmin = [];
$resLv = $myDB->query("SELECT id, titolo, descrizione, file_nome, punteggioL, flag, visibile FROM Livelli ORDER BY $orderSql");
if ($resLv) {
    while ($r = $resLv->fetch_assoc()) {
        $livelliAdmin[] = $r;
    }
}

// Calcola statistiche sfide direttamente dal database
$totaleSfide = 0;
$sfideVisibili = 0;
$sfideNonVisibili = 0;

$statsResult = $myDB->query("
    SELECT 
        COUNT(*) as totale,
        SUM(CASE WHEN visibile = 1 THEN 1 ELSE 0 END) as visibili,
        SUM(CASE WHEN visibile = 0 THEN 1 ELSE 0 END) as non_visibili
    FROM Livelli
");

if ($statsResult && $statsRow = $statsResult->fetch_assoc()) {
    $totaleSfide = intval($statsRow['totale']);
    $sfideVisibili = intval($statsRow['visibili']);
    $sfideNonVisibili = intval($statsRow['non_visibili']);
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Admin - Gestione Gioco</title>
    <link rel="stylesheet" href="stile.css">
    <link rel="icon" href="https://olivettiopenday.altervista.org/immagini/Opendaylogo.ico" type="image/x-icon">
    <style>
        body {
            background: #f7f9fa;
        }
        main {
            max-width: 1200px; /* aumentato per area admin più larga */
            margin: 40px auto 0 auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 6px 32px rgba(44,62,80,0.10);
            padding: 48px 36px 40px 36px;
        }
        h1 {
            color: #1565c0;
            text-align: center;
            margin-bottom: 32px;
            letter-spacing: 1px;
            font-size: 2.1em;
            font-weight: 700;
        }
        h2 {
            color: #1976d2;
            margin-top: 32px;
            margin-bottom: 16px;
            font-size: 1.2em;
            font-weight: 600;
        }
        form {
            display: flex;
            gap: 12px;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }
        form input[type="text"], form input[type="number"] {
            padding: 8px 12px;
            border-radius: 7px;
            border: 1.5px solid #b0bec5;
            background: #f7f9fa;
            font-size: 1em;
            transition: border 0.18s;
        }
        form input[type="text"]:focus, form input[type="number"]:focus {
            border: 1.5px solid #1976d2;
            outline: none;
        }
        form button, .cta-btn {
            background: linear-gradient(90deg, #1976d2 60%, #43a047 100%);
            color: #fff;
            border: none;
            border-radius: 7px;
            padding: 10px 22px;
            font-size: 1em;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s;
            box-shadow: 0 2px 8px rgba(25,118,210,0.07);
        }
        form button:hover, .cta-btn:hover {
            background: linear-gradient(90deg, #1565c0 60%, #388e3c 100%);
            box-shadow: 0 4px 16px rgba(25,118,210,0.13);
        }
        .cta-btn[disabled] {
            background: #b0bec5 !important;
            cursor: not-allowed !important;
            color: #fff !important;
        }
        table.box {
            border-collapse: collapse;
            margin-top: 12px;
            width: 100%;
            background: #f6f8fa;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(25,118,210,0.06);
        }
        table.box th, table.box td {
            border: 1px solid #cfd8dc;
            padding: 12px 8px;
            text-align: center;
            font-size: 1.05em;
        }
        table.box th {
            background: #e3f2fd;
            color: #1976d2;
            font-weight: bold;
            font-size: 1.08em;
        }
        table.box tr:nth-child(even) {
            background: #f7f9fa;
        }
        table.box tr:hover {
            background: #e3f2fd;
            transition: background 0.18s;
        }
        table.box td form {
            margin: 0;
            display: inline;
        }
        table.box button {
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 1em;
            background: #e53935;
            color: #fff;
            border: none;
            cursor: pointer;
            transition: background 0.18s;
        }
        table.box button:hover {
            background: #b71c1c;
        }
        @media (max-width: 700px) {
            main {
                padding: 16px 4px;
            }
            table.box th, table.box td {
                font-size: 0.97em;
                padding: 7px 2px;
            }
        }
        /* Admin grid: left content + right sidebar for Livelli */
        .admin-grid {
            display: flex;
            gap: 22px;
            align-items: flex-start;
            max-width: 1100px;
            margin: 0 auto;
        }
        .admin-left { flex: 1; min-width: 0; }
        .admin-right { width: 360px; }
        .levels-box {
            background: #fff;
            border-radius: 12px;
            padding: 14px;
            box-shadow: 0 6px 18px rgba(44,62,80,0.06);
            border: 1px solid #e3f2fd;
            position: relative; /* per overlay quando bloccato */
        }
        .levels-box .overlay-locked {
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(4px);
            display:flex;
            align-items:center;
            justify-content:center;
            color:#1565c0;
            font-weight:700;
            font-size: 1.1em;
            z-index: 40;
            pointer-events: auto;
            border-radius: 12px;
            border: 2px solid #e3f2fd;
            text-shadow: 0 1px 2px rgba(255,255,255,0.8);
        }
        /* Generic overlay for any admin card when management is locked */
        .admin-card .overlay-locked {
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(4px);
            display:flex;
            align-items:center;
            justify-content:center;
            color:#1565c0;
            font-weight:700;
            font-size: 1.1em;
            z-index: 40;
            pointer-events: auto;
            border-radius: 12px;
            border: 2px solid #e3f2fd;
            text-shadow: 0 1px 2px rgba(255,255,255,0.8);
        }
        .levels-list { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .levels-list th, .levels-list td { padding: 8px; text-align: left; border-bottom: 1px solid #eef6ff; font-size:0.95em; }
        .levels-list th { color:#1976d2; font-weight:700; }
        .levels-list tr:hover { background: #f6fbff; }
        .levels-actions button { background:#e53935; padding:6px 10px; border-radius:6px; border:none; color:#fff; cursor:pointer; }
        @media (max-width: 900px) {
            .admin-grid { flex-direction: column; }
            .admin-right { width: 100%; }
        }

        /* Ensure both boxes share the same sizing and align nicely */
        .two-boxes > .box-team,
        .two-boxes > .box-levels {
            flex: 1 1 0;
            display: flex;
            flex-direction: column;
        }

        /* Make admin cards fill their container and have matching min-height */
        .admin-card {
            background:#fff;
            border-radius:12px;
            padding:18px;
            box-shadow:0 6px 22px rgba(44,62,80,0.06);
            border:1px solid #f0f6fb;
            display:flex;
            flex-direction:column;
            min-height:580px; /* ridotto per compattare meglio il layout */
            position: relative; /* allow overlay locking */
        }

        /* Fixed-size area for tables so boxes never change size and no scrollbars appear */
        .table-scroll {
            height: 530px; /* altezza di default (usata per livelli) */
            overflow: hidden; /* hide overflow — pagination will show only page rows */
            flex: none;
            margin-top:8px;
            position: relative;
            box-sizing: border-box;
        }
        /* Variante ridotta per tabella squadre (meno righe / contenuto più compatto) */
        .table-scroll.table-scroll-teams { height: 470px; }
        /* Riduce min-height solo per la card delle squadre per eliminare spazio eccessivo */
        .box-team.admin-card { min-height: 520px; }
        /* Allinea l'altezza delle righe tra le due tabelle per compattezza */
        #teamsTable tr, #levelsTable tr { height: auto; }
        #levelsTable td, #levelsTable th, #teamsTable td, #teamsTable th { padding: 6px 8px; }

        /* Card used by both panels to keep uniform look */
        .admin-card {
            background:#fff;
            border-radius:12px;
            padding:18px;
            box-shadow:0 6px 22px rgba(44,62,80,0.06);
            border:1px solid #f0f6fb;
        }
    .panel-title { color:#1976d2; font-weight:700; margin-top:0; margin-bottom:12px; text-align:center; }
    /* Center smaller section headings inside admin cards */
    .admin-card h3 { text-align:center; color:#1976d2; margin-top:8px; margin-bottom:8px; }
    /* Constrain add-team inputs so they don't stretch full width and remain centered */
    .add-team-form input { max-width:340px; flex: 1 1 240px; }
        .box-team .box { margin-top:10px; }
        /* Modal styles + animations */
        .modal-overlay {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            background: rgba(0,0,0,0.45);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow: hidden;
        }
        .modal-overlay.show {
            display: flex !important;
        }
        .modal {
            background:#fff;
            border-radius:12px;
            max-width:600px;
            width:90%;
            max-height: calc(100vh - 40px);
            box-shadow:0 20px 60px rgba(3,19,46,0.18);
            padding:0;
            display: flex;
            flex-direction: column;
            position: relative;
            margin: auto;
        }
        .modal-header { 
            display:flex;
            align-items:center;
            justify-content:space-between;
            margin-bottom:0;
            flex-shrink:0;
            padding:20px 20px 16px 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        .modal-close { background:transparent;border:none;font-size:20px;cursor:pointer;color:#666;padding:6px;border-radius:6px; }
        .modal-close:hover { background:#f0f4fb; }
        .modal-body { 
            flex:1 1 auto;
            overflow-y:auto;
            overflow-x:hidden;
            padding:20px;
            -webkit-overflow-scrolling: touch;
            min-height: 0;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .modal-body::-webkit-scrollbar {
            width: 8px;
        }
        .modal-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        .modal-body::-webkit-scrollbar-thumb {
            background: #b0bec5;
            border-radius: 10px;
        }
        .modal-body::-webkit-scrollbar-thumb:hover {
            background: #90a4ae;
        }
        /* Section title shown above inputs inside modals */
        .modal-section-title {
            font-size:1.02em;
            color:#1565c0;
            margin:0 0 6px 0;
            font-weight:700;
        }
        /* small info button in levels table */
        .info-btn {
            background: #03a9f4; /* flat azzurro */
            color:#fff;
            border:none;
            width:36px;
            height:36px;
            border-radius:6px;
            cursor:pointer;
            font-weight:700;
            font-size:15px;
            line-height:1;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            box-shadow:0 6px 14px rgba(3,169,244,0.12);
            transition:transform 120ms ease, box-shadow 120ms ease, background 120ms ease;
        }
        .info-btn:hover { background:#039be5; transform:translateY(-2px); box-shadow:0 10px 22px rgba(3,169,244,0.14); }
        .info-btn:active { transform:translateY(0); }
        /* Footer area for table pagers */
    .table-footer { 
        text-align: center; 
        margin-top: 16px;
        padding-top: 12px;
        border-top: 1px solid #e3f2fd;
    }
    .table-pager { 
        display: inline-flex; 
        gap: 8px; 
        align-items: center; 
        justify-content: center; 
    }
    .table-pager .cta-btn { 
        padding: 8px 14px; 
        font-size: 0.95em;
        min-width: 40px;
        border: 1px solid transparent;
    }
    .table-pager .cta-btn:not([disabled]):hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(25, 118, 210, 0.2);
    }
    .table-pager .cta-btn[disabled] { 
        background: #e0e0e0 !important;
        color: #999 !important;
        cursor: not-allowed;
        opacity: 0.5;
    }
    .table-pager .cta-btn.current-page {
        background: linear-gradient(90deg, #1565c0 60%, #388e3c 100%) !important;
        box-shadow: 0 4px 12px rgba(21, 101, 192, 0.35) !important;
        font-weight: 700;
        border: 2px solid #fff;
        transform: scale(1.1);
        color: #fff !important;
    }
    .table-pager .cta-btn.current-page:hover {
        transform: scale(1.1) translateY(-1px);
        box-shadow: 0 6px 16px rgba(21, 101, 192, 0.45) !important;
    }
    
    /* File Upload Drag & Drop Zone */
    .file-upload-wrapper { margin: 0; }
    .drop-zone {
        border: 2px dashed #b0bec5;
        border-radius: 10px;
        padding: 0;
        text-align: center;
        background: #fafbfc;
        transition: all 0.3s ease;
        cursor: pointer;
        overflow: hidden;
    }
    .drop-zone-content {
        padding: 24px 16px;
    }
    .drop-zone:hover {
        border-color: #1565c0;
        background: #f0f7ff;
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(21, 101, 192, 0.1);
    }
    .drop-zone.drag-over {
        border-color: #1976d2;
        border-style: solid;
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        transform: scale(1.01);
        box-shadow: 0 6px 18px rgba(25, 118, 210, 0.2);
    }
    .drop-zone-icon {
        font-size: 42px;
        margin-bottom: 8px;
        opacity: 0.8;
        animation: float 3s ease-in-out infinite;
    }
    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-6px); }
    }
    .drop-zone-text {
        color: #546e7a;
        font-size: 0.88em;
        line-height: 1.6;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
    }
    .drop-zone-text strong {
        color: #37474f;
        font-size: 1em;
    }
    .drop-zone-or {
        font-size: 0.8em;
        color: #90a4ae;
        margin: 1px 0;
    }
    .file-btn {
        display: inline-block;
        padding: 7px 18px;
        background: linear-gradient(135deg, #1976d2 0%, #1565c0 100%);
        color: #fff;
        border-radius: 7px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.85em;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(21, 101, 192, 0.25);
        margin-top: 4px;
    }
    .file-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(21, 101, 192, 0.35);
        background: linear-gradient(135deg, #1e88e5 0%, #1976d2 100%);
    }
    .file-btn:active {
        transform: translateY(0);
    }
    .file-name {
        margin: 0;
        color: #fff;
        font-weight: 600;
        font-size: 0.85em;
        padding: 12px 16px;
        background: linear-gradient(135deg, #43a047 0%, #2e7d32 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border-top: 2px solid rgba(255,255,255,0.2);
        animation: slideDown 0.3s ease-out;
    }
    @keyframes slideDown {
        from { max-height: 0; opacity: 0; }
        to { max-height: 50px; opacity: 1; }
    }
    .file-name:empty {
        display: none;
    }
    
    /* Modern Form Styles */
    .modern-form {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .form-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .form-label {
        font-weight: 600;
        color: #37474f;
        font-size: 0.88em;
        letter-spacing: 0.3px;
    }
    .form-label .required {
        color: #e53935;
        margin-left: 2px;
    }
    .form-input,
    .form-textarea {
        padding: 10px 12px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 0.92em;
        font-family: inherit;
        transition: all 0.2s ease;
        background: #fafbfc;
    }
    .form-input:focus,
    .form-textarea:focus {
        outline: none;
        border-color: #1565c0;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(21, 101, 192, 0.08);
    }
    .form-input::placeholder,
    .form-textarea::placeholder {
        color: #90a4ae;
    }
    .form-textarea {
        resize: vertical;
        min-height: 80px;
        line-height: 1.5;
    }
    .form-row {
        display: flex;
        gap: 10px;
    }
    .form-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 8px;
        padding-top: 14px;
        border-top: 1px solid #e0e0e0;
    }
    .btn-primary,
    .btn-secondary {
        padding: 11px 20px;
        border: none;
        border-radius: 8px;
        font-size: 0.95em;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        letter-spacing: 0.3px;
    }
    .btn-primary {
        background: linear-gradient(135deg, #1976d2 0%, #43a047 100%);
        color: #fff;
        box-shadow: 0 4px 14px rgba(25, 118, 210, 0.3);
    }
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(25, 118, 210, 0.4);
    }
    .btn-primary:active {
        transform: translateY(0);
    }
    .btn-secondary {
        background: #eceff1;
        color: #546e7a;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    .btn-secondary:hover {
        background: #cfd8dc;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }
    .btn-secondary:active {
        transform: translateY(0);
    }
    .btn-icon {
        font-size: 1.1em;
    }
    </style>
</head>
<body>
    <main>
        <h1>Area Admin</h1>

        <!-- Top controls: timer + start/show options -->
        <div class="top-controls" style="max-width:900px;margin:0 auto 22px;">
            <div id="admin-timer-box" style="max-width:420px;margin:0 auto 12px auto;">
                <div style="margin-bottom:8px;font-weight:bold;color:#1976d2;text-align:center;">Tempo rimanente</div>
                <div style="position:relative;height:38px;background:#e3f2fd;border-radius:18px;overflow:hidden;">
                    <div id="admin-timer-bar" style="position:absolute;left:0;top:0;height:100%;background:linear-gradient(90deg,#43a047 60%,#1976d2 100%);width:100%;transition:width 1s;"></div>
                    <div id="admin-timer-text" style="position:absolute;left:0;top:0;width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:1.1em;font-weight:bold;color:#1565c0;letter-spacing:1px;"></div>
                </div>
            </div>

            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:6px;">
                <form method="post" style="display:flex;align-items:center;gap:8px;" onsubmit="return confirmStartGame();">
                    <label for="durata_gioco" style="margin-right:6px;">Durata (minuti):</label>
                    <input type="number" id="durata_gioco" name="durata_gioco" min="1" max="50000" value="60" required style="width:80px;padding:6px;border-radius:8px;border:1px solid #cfd8dc;">
                    <button type="submit" name="avvia_gioco" class="cta-btn" <?php if ($giocoAvviato) echo 'disabled style="background:#b0bec5;cursor:not-allowed;"'; ?>>
                        🚦 <?php echo $giocoAvviato ? 'Gioco Avviato' : 'Avvia il gioco'; ?>
                    </button>
                </form>

                <form method="post" style="">
                    <button type="submit" name="mostra_risultati" class="cta-btn" style="background:#ffd600;color:#222;font-weight:bold;" <?php $res = $myDB->query("SELECT valore FROM Configurazione WHERE chiave = 'mostra_risultati'"); $mostraRisultati = ($res && $row = $res->fetch_assoc()) ? $row['valore'] == '1' : false; if ($mostraRisultati) echo 'disabled'; ?>>🏆 Mostra Risultati a Tutti</button>
                </form>

                <form method="post" style="">
                    <button type="submit" name="mostra_spiegazione" class="cta-btn" style="background: linear-gradient(90deg, #00bcd4 60%, #00e5ff 100%); color: #fff; font-weight: bold; box-shadow: 0 2px 8px #00bcd433;" <?php $res = $myDB->query("SELECT valore FROM Configurazione WHERE chiave = 'mostra_spiegazione'"); $mostraSpiegazione = ($res && $row = $res->fetch_assoc()) ? $row['valore'] == '1' : false; if ($mostraSpiegazione) echo 'disabled'; ?>>📢 Mostra spiegazione a tutti</button>
                </form>

                <form action="index.php" method="get">
                    <button type="submit" class="cta-btn" style="background:#43a047;">🏠 Torna alla Home</button>
                </form>
            </div>
            <!-- Auto-refresh small status + toggle -->
            <div id="auto-refresh-control" style="margin-top:10px; display:flex; align-items:center; justify-content:center; gap:10px; font-size:0.9em; color:#546e7a;">
                <span>Prossimo aggiornamento tra: <strong id="refresh-countdown" style="color:#1976d2;">—</strong></span>
                <button id="toggle-refresh" class="cta-btn" type="button" style="padding:6px 10px; font-size:0.9em; background:#90a4ae;">⏸️ Pausa</button>
            </div>
        </div>

        <!-- Two boxes side-by-side: teams management | levels management -->
        <!-- Layout verticale: Squadre sopra, Sfide sotto -->
        <div class="admin-layout" style="display:flex;flex-direction:column;gap:28px;max-width:1100px;margin:0 auto;">
            
            <!-- BOX SQUADRE -->
            <div class="box-team admin-card">
                <h2 class="panel-title">🏆 Gestione Squadre</h2>
                <h3 style="margin-top:14px;color:#1976d2;font-size:1.1em;">Aggiungi Squadra</h3>
                <div style="text-align:center;margin-bottom:16px;">
                    <button id="openAddTeamBtn" class="cta-btn" style="padding:10px 18px;" <?php if ($giocoAvviato) echo 'disabled title="Impossibile aggiungere mentre la partita è avviata"'; ?>>➕ Apri form per nuova squadra</button>
                </div>

                <h3 style="margin-top:20px;color:#1976d2;font-size:1.1em;border-top:2px solid #e3f2fd;padding-top:18px;">Squadre e punteggi</h3>
                    <h5 style="margin-top:20px;color:#1976d2;font-size:1.1em;border-top:2px solid #e3f2fd;padding-top:18px; text-align:center;">Squadre Totali: <span style="color: green" ><?php echo count($squadre); ?></span></h5>
                    <div class="table-scroll table-scroll-teams">
                    <table id="teamsTable" class="box" style="margin-top:12px;">
                    <tr>
                        <th>Nome</th>
                        <th>Password</th>
                        <th>Punteggio</th>
                        <th>Elimina</th>
                    </tr>
                    <?php foreach ($squadre as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['nome']); ?></td>
                        <td><?php echo htmlspecialchars($s['passwd']); ?></td>
                        <td><?php echo isset($s['punti']) ? intval($s['punti']) : 0; ?></td>
                        <td>
                            <?php if (strtolower($s['nome']) !== 'admin'): ?>
                                <?php if ($giocoAvviato): ?>
                                    <!-- Partita avviata: mostra bottone disabilitato -->
                                    <button style="background:#e53935;color:#fff;border:none;border-radius:4px;padding:6px 10px;opacity:0.4;cursor:not-allowed;" disabled title="Non puoi eliminare squadre durante la partita">🗑️</button>
                                <?php else: ?>
                                    <!-- Partita non avviata: mostra form funzionante -->
                                    <form method="post" style="margin:0;">
                                        <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                                        <input type="hidden" name="team_to_delete" value="<?php echo htmlspecialchars($s['nome']); ?>">
                                        <button type="submit" name="delete_team" style="background:#e53935;color:#fff;border:none;border-radius:4px;padding:6px 10px;cursor:pointer;" onclick="return confirm('Sei sicuro di voler eliminare questa squadra?');">🗑️</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color:#b0bec5;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                </div>
                <div class="table-footer">
                    <div id="teamsPager" class="table-pager"></div>
                </div>
            </div>

            <!-- BOX SFIDE -->
            <div class="levels-box admin-card">
                <h2 class="panel-title">🎯 Gestione Sfide</h2>
                <h3 style="margin-top:14px;color:#1976d2;font-size:1.1em;">Aggiungi nuova sfida</h3>
                <div style="text-align:center;margin-bottom:16px;">
                    <button id="openAddLevelBtn" class="cta-btn" style="padding:10px 18px;" <?php if ($giocoAvviato) echo 'disabled title="Impossibile aggiungere sfide mentre la partita è avviata"'; ?>>➕ Apri form per nuova sfida</button>
                </div>
                
                <h3 style="margin-top:20px;color:#1976d2;font-size:1.1em;border-top:2px solid #e3f2fd;padding-top:18px;">Sfide attive</h3>
                <h5 style="margin-top:20px;color:#1976d2;font-size:1.1em;border-top:2px solid #e3f2fd;padding-top:18px;text-align:center;">Sfide Totali: <span style="color: green"><?php echo $totaleSfide; ?></span> | Sfide visibili: <span style="color: green"><?php echo $sfideVisibili; ?></span> | Sfide non visibili: <span style="color: green"><?php echo $sfideNonVisibili; ?></span></h5>
                <form method="get" style="text-align:center;margin:14px 0;">
                    <label for="order" style="margin-right:8px;font-weight:600;color:#1565c0;">Ordina sfide:</label>
                    <select id="order" name="order" onchange="this.form.submit()" style="padding:8px 10px;border:1px solid #cfd8dc;border-radius:6px;background:#fff;min-width:210px;">
                        <option value="id_asc"      <?php if($order==='id_asc') echo 'selected'; ?>>ID ↑</option>
                        <option value="id_desc"     <?php if($order==='id_desc') echo 'selected'; ?>>ID ↓</option>
                        <option value="title_asc"   <?php if($order==='title_asc') echo 'selected'; ?>>Titolo A→Z</option>
                        <option value="title_desc"  <?php if($order==='title_desc') echo 'selected'; ?>>Titolo Z→A</option>
                        <option value="score_asc"   <?php if($order==='score_asc') echo 'selected'; ?>>Punti ↑</option>
                        <option value="score_desc"  <?php if($order==='score_desc') echo 'selected'; ?>>Punti ↓</option>
                        <option value="visible_desc"<?php if($order==='visible_desc') echo 'selected'; ?>>Visibili prima</option>
                        <option value="visible_asc" <?php if($order==='visible_asc') echo 'selected'; ?>>Nascoste prima</option>
                    </select>
                </form>
                <?php if (empty($livelliAdmin)): ?>
                    <div style="color:#777;margin:16px 0;text-align:center;padding:20px;background:#f8f9fa;border-radius:8px;">Nessuna sfida al momento.</div>
                <?php else: ?>
                    <div class="table-scroll">
                    <table id="levelsTable" class="box levels-list" style="margin-top:12px;">
                        <tr><th>Titolo</th><th style="width:60px;">Descr.</th><th style="width:110px;">Punti</th><th style="width:140px;">Flag</th><th style="width:100px;">Visibile</th><th>Elimina</th></tr>
                        <?php foreach ($livelliAdmin as $lv): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($lv['titolo']); ?></td>
                            <td style="text-align:center;">
                                <!-- Small info button that opens a modal with the description (use data-attributes to avoid quoting issues) -->
                                <button class="info-btn view-level-btn" 
                                    title="Dettagli sfida"
                                    aria-label="Dettagli sfida"
                                    data-title="<?php echo htmlspecialchars($lv['titolo'], ENT_QUOTES); ?>" 
                                    data-desc="<?php echo htmlspecialchars($lv['descrizione'], ENT_QUOTES); ?>" 
                                    data-file="<?php echo htmlspecialchars($lv['file_nome'], ENT_QUOTES); ?>" 
                                    data-flag="<?php echo htmlspecialchars($lv['flag'], ENT_QUOTES); ?>">i</button>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($giocoAvviato): ?>
                                    <?php echo isset($lv['punteggioL']) ? intval($lv['punteggioL']) : 0; ?>
                                <?php else: ?>
                                    <form method="post" style="display:inline-flex;align-items:center;gap:4px;margin:0;">
                                        <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                                        <input type="hidden" name="level_id" value="<?php echo intval($lv['id']); ?>">
                                        <input type="number" name="new_points" min="0" value="<?php echo isset($lv['punteggioL']) ? intval($lv['punteggioL']) : 0; ?>" style="width:70px;padding:4px 6px;border:1px solid #cfd8dc;border-radius:4px;font-size:0.85em;" />
                                        <button type="submit" name="update_score" style="background:#1565c0;color:#fff;border:none;border-radius:4px;padding:4px 8px;font-size:0.75em;cursor:pointer;" title="Salva punteggio">💾</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <div class="flag-wrapper" data-flag="<?php echo htmlspecialchars($lv['flag'], ENT_QUOTES); ?>" data-editable="<?php echo $giocoAvviato ? '0':'1'; ?>" style="display:inline-block;min-width:90px;cursor:pointer;">
                                    <span class="flag-masked" style="letter-spacing:2px;">••••</span>
                                    <div class="flag-editor" style="display:none;">
                                        <?php if (!$giocoAvviato): ?>
                                        <form method="post" style="display:inline-flex;align-items:center;gap:4px;margin:0;">
                                            <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                                            <input type="hidden" name="level_id" value="<?php echo intval($lv['id']); ?>">
                                            <input type="text" name="new_flag" value="<?php echo htmlspecialchars($lv['flag']); ?>" style="width:90px;padding:4px 6px;border:1px solid #cfd8dc;border-radius:4px;font-size:0.8em;" />
                                            <button type="submit" name="update_flag" style="background:#00695c;color:#fff;border:none;border-radius:4px;padding:4px 8px;font-size:0.75em;cursor:pointer;" title="Salva flag">💾</button>
                                        </form>
                                        <?php else: ?>
                                            <span class="flag-value" style="font-size:0.85em;"></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($giocoAvviato): ?>
                                    <!-- Partita avviata: mostra solo l'indicatore -->
                                    <span style="font-size:1.3em;" title="<?php echo $lv['visibile'] ? 'Visibile ai giocatori' : 'Nascosta ai giocatori'; ?>">
                                        <?php echo $lv['visibile'] ? '👁️' : '🚫'; ?>
                                    </span>
                                <?php else: ?>
                                    <!-- Form per cambiare visibilità -->
                                    <form method="post" style="margin:0;">
                                        <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                                        <input type="hidden" name="level_id" value="<?php echo intval($lv['id']); ?>">
                                        <input type="hidden" name="current_visible" value="<?php echo intval($lv['visibile']); ?>">
                                        <button type="submit" name="toggle_visibility" 
                                            style="background:<?php echo $lv['visibile'] ? '#4caf50' : '#ff9800'; ?>;color:#fff;border:none;border-radius:4px;padding:6px 12px;cursor:pointer;font-size:0.9em;"
                                            title="<?php echo $lv['visibile'] ? 'Nascondi sfida' : 'Rendi visibile'; ?>">
                                            <?php echo $lv['visibile'] ? '👁️ Visibile' : '🚫 Nascosta'; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <?php if ($giocoAvviato): ?>
                                    <!-- Partita avviata: mostra bottone disabilitato -->
                                    <button style="background:#e53935;color:#fff;border:none;border-radius:4px;padding:6px 10px;opacity:0.4;cursor:not-allowed;" disabled title="Non puoi eliminare sfide durante la partita">🗑️</button>
                                <?php else: ?>
                                    <!-- Form per eliminare il livello -->
                                    <form method="post" style="margin:0;">
                                        <input type="hidden" name="order" value="<?php echo htmlspecialchars($order); ?>">
                                        <input type="hidden" name="level_id" value="<?php echo intval($lv['id']); ?>">
                                        <button type="submit" name="delete_level" style="background:#e53935;color:#fff;border:none;border-radius:4px;padding:6px 10px;cursor:pointer;" onclick="return confirm('Sei sicuro di voler eliminare questa sfida?');">🗑️</button>                                    
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    </div>
                    <div class="table-footer">
                        <div id="levelsPager" class="table-pager"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <form method="post" style="margin:40px auto 0 auto; text-align:center;">
            <button type="submit" name="reset_config" class="cta-btn" style="background:#e53935; color:#fff; font-weight:bold;">
                🔄 Reset Configurazione
            </button>
            <button type="submit" name="reset_totale" class="cta-btn" style="background:#e53935; color:#fff; font-weight:bold;">
                🔄 Reset Totale
            </button>
        </form>
        <br><br>
         <div style="text-align:center; margin-bottom: 32px;">
        <a href="allegati/Spiegazione_Livelli.txt" download class="cta-btn" style="background:linear-gradient(90deg,#00bcd4 60%,#00e5ff 100%);color:#fff;font-weight:bold;box-shadow:0 2px 8px #00bcd433;">
            📥 Spiegazione
        </a>
    </div>
    </main>
   
    <!-- MODALS - Positioned at body level for proper fixed centering -->
    
    <!-- Modal per aggiungere una nuova squadra -->
    <div id="addTeamModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 style="margin:0;color:#1565c0;">Aggiungi nuova squadra</h3>
                <button class="modal-close" onclick="closeAddTeamModal()">✕</button>
            </div>
            <div class="modal-body">
                <form method="post" id="addTeamForm" style="display:flex;flex-direction:column;gap:10px;">
                    <h4 class="modal-section-title">Dettagli squadra</h4>
                    <input type="text" name="nome" placeholder="Nome squadra" required style="padding:8px;border-radius:7px;border:1px solid #cfd8dc;">
                    <input type="text" name="passwd" placeholder="Password" required style="padding:8px;border-radius:7px;border:1px solid #cfd8dc;">
                    <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;">
                        <button type="button" class="cta-btn" onclick="closeAddTeamModal()" style="background:#b0bec5;color:#fff;">Annulla</button>
                        <button type="submit" name="add_team" class="cta-btn">➕ Aggiungi Squadra</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal per aggiungere una nuova sfida -->
    <div id="addLevelModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 style="margin:0;color:#1565c0;">Aggiungi nuova sfida</h3>
                <button class="modal-close" onclick="closeAddLevelModal()">✕</button>
            </div>
            <div class="modal-body">
                <form method="post" enctype="multipart/form-data" id="addLevelForm" class="modern-form">
                    <h4 class="modal-section-title">Dettagli sfida</h4>
                    
                    <div class="form-field">
                        <label for="liv_titolo" class="form-label">Titolo della sfida <span class="required">*</span></label>
                        <input type="text" id="liv_titolo" name="liv_titolo" placeholder="Es. The Legend of the Hidden Code" required class="form-input">
                    </div>
                    
                    <div class="form-field">
                        <label for="liv_descr" class="form-label">Descrizione</label>
                        <textarea id="liv_descr" name="liv_descr" placeholder="Inserisci una descrizione dettagliata della sfida..." rows="4" class="form-textarea"></textarea>
                    </div>
                    
                    <div class="form-field">
                        <label class="form-label">File allegato</label>
                        <input type="file" name="liv_file" id="liv_file" accept="*/*" style="display:none;">
                        <div id="dropZone" class="drop-zone">
                            <div class="drop-zone-content">
                                <div class="drop-zone-icon">📁</div>
                                <div class="drop-zone-text">
                                    <strong>Trascina qui il file</strong>
                                    <span class="drop-zone-or">oppure</span>
                                    <label for="liv_file" class="file-btn">Scegli file</label>
                                </div>
                            </div>
                            <div id="fileName" class="file-name"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-field" style="flex:1;">
                            <label for="liv_points" class="form-label">Punteggio <span class="required">*</span></label>
                            <input type="number" id="liv_points" name="liv_points" placeholder="100" value="100" required class="form-input" min="0">
                        </div>
                        
                        <div class="form-field" style="flex:2;">
                            <label for="liv_flag" class="form-label">Flag <span class="required">*</span></label>
                            <input type="text" id="liv_flag" name="liv_flag" placeholder="flag{esempio_flag}" required class="form-input">
                        </div>
                    </div>
                    
                    <div class="form-field">
                        <label class="form-label checkbox-label">
                            <input type="checkbox" name="liv_visibile" id="liv_visibile" checked style="margin-right:8px;">
                            Visibile ai giocatori
                        </label>
                        <small style="color:#666;display:block;margin-top:5px;">Se deselezionato, la sfida sarà nascosta ai giocatori</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="closeAddLevelModal()">Annulla</button>
                        <button type="submit" name="add_level" class="btn-primary">
                            <span class="btn-icon">➕</span>
                            Aggiungi Sfida
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal per visualizzare la descrizione di una sfida -->
    <div id="viewLevelModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 id="view-level-title" style="margin:0;color:#1565c0;"></h3>
                <button class="modal-close" onclick="closeViewLevelModal()">✕</button>
            </div>
            <div class="modal-body">
                <div id="view-level-desc" style="white-space:pre-wrap;color:#333;margin-bottom:10px;word-wrap:break-word;overflow-wrap:break-word;"></div>
                <div style="font-size:0.95em;color:#555;">
                    <div><strong>File:</strong> <span id="view-level-file" style="word-wrap:break-word;overflow-wrap:break-word;">—</span></div>
                    <div><strong>Flag:</strong> <span id="view-level-flag" style="word-wrap:break-word;overflow-wrap:break-word;">—</span></div>
                </div>
            </div>
        </div>
    </div>
   
    <script>
        // Conferma avvio gioco con avviso
        function confirmStartGame() {
            return confirm(
                '⚠️ ATTENZIONE!\n\n' +
                'Stai per avviare la partita.\n\n' +
                '❌ Una volta avviata NON sarà più possibile:\n' +
                '   • Aggiungere nuove squadre\n' +
                '   • Eliminare squadre esistenti\n' +
                '   • Aggiungere nuove sfide\n' +
                '   • Eliminare sfide esistenti\n\n' +
                '✅ Potrai solo:\n' +
                '   • Visualizzare squadre e punteggi\n' +
                '   • Visualizzare le sfide\n' +
                '   • Monitorare l\'avanzamento della partita\n\n' +
                'Sei sicuro di voler avviare il gioco?'
            );
        }
        
        // Modal control for Add Level
        function openAddLevelModal() {
            var modal = document.getElementById('addLevelModal');
            if (!modal) return;
            // allow CSS to pick up and animate
            setTimeout(function(){ modal.classList.add('show'); }, 10);
            document.body.style.overflow = 'hidden';
            // focus first input
            var focusEl = modal.querySelector('input,button,textarea'); if (focusEl) focusEl.focus();
        }
        function closeAddLevelModal() {
            var modal = document.getElementById('addLevelModal');
            if (!modal) return;
            modal.classList.remove('show');
            document.body.style.overflow = '';
            // Reset file upload when closing
            resetFileUpload();
        }
        
        // File Upload Handler
        function resetFileUpload() {
            var fileInput = document.getElementById('liv_file');
            var fileName = document.getElementById('fileName');
            if (fileInput) fileInput.value = '';
            if (fileName) fileName.textContent = '';
        }
        
        function handleFileSelect(files) {
            if (files && files.length > 0) {
                var file = files[0];
                var fileName = document.getElementById('fileName');
                if (fileName) {
                    fileName.textContent = '📎 ' + file.name;
                }
            }
        }
        
        function setupFileUpload() {
            var dropZone = document.getElementById('dropZone');
            var fileInput = document.getElementById('liv_file');
            
            if (!dropZone || !fileInput) return;
            
            // Click on drop zone to trigger file input
            dropZone.addEventListener('click', function(e) {
                if (e.target.tagName !== 'LABEL') {
                    fileInput.click();
                }
            });
            
            // File input change
            fileInput.addEventListener('change', function() {
                handleFileSelect(this.files);
            });
            
            // Drag & drop events
            dropZone.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.add('drag-over');
            });
            
            dropZone.addEventListener('dragleave', function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('drag-over');
            });
            
            dropZone.addEventListener('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('drag-over');
                
                var files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    handleFileSelect(files);
                }
            });
        }
        // Modal control for Add Team
        function openAddTeamModal() {
            var modal = document.getElementById('addTeamModal');
            if (!modal) return;
            setTimeout(function(){ modal.classList.add('show'); }, 10);
            document.body.style.overflow = 'hidden';
            var focusEl = modal.querySelector('input,button,textarea'); if (focusEl) focusEl.focus();
        }
        function closeAddTeamModal() {
            var modal = document.getElementById('addTeamModal');
            if (!modal) return;
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
        document.addEventListener('DOMContentLoaded', function() {
            // Setup file upload drag & drop
            setupFileUpload();
            
            var btn = document.getElementById('openAddLevelBtn');
            if (btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Prevent opening if disabled
                    if (btn.disabled) return;
                    openAddLevelModal();
                });
            }
            var btnTeam = document.getElementById('openAddTeamBtn');
            if (btnTeam) {
                btnTeam.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (btnTeam.disabled) return;
                    openAddTeamModal();
                });
            }
            // Close modal on overlay click
            var overlay = document.getElementById('addLevelModal');
            if (overlay) {
                overlay.addEventListener('click', function(ev) {
                    if (ev.target === overlay) closeAddLevelModal();
                });
            }
            var overlayTeam = document.getElementById('addTeamModal');
            if (overlayTeam) {
                overlayTeam.addEventListener('click', function(ev) {
                    if (ev.target === overlayTeam) closeAddTeamModal();
                });
            }
            var overlayView = document.getElementById('viewLevelModal');
            if (overlayView) {
                overlayView.addEventListener('click', function(ev) {
                    if (ev.target === overlayView) closeViewLevelModal();
                });
            }
            // close modals with ESC
            document.addEventListener('keydown', function(ev) {
                if (ev.key === 'Escape') {
                    var open = document.querySelector('.modal-overlay.show');
                    if (!open) return;
                    if (open.id === 'addLevelModal') closeAddLevelModal();
                    else if (open.id === 'addTeamModal') closeAddTeamModal();
                    else if (open.id === 'viewLevelModal') closeViewLevelModal();
                }
            });
            // Event delegation for view-level buttons (use data-attributes)
            document.addEventListener('click', function(ev) {
                var btn = ev.target.closest && ev.target.closest('.view-level-btn');
                if (!btn) return;
                // read data attributes safely
                var title = btn.getAttribute('data-title') || '';
                var desc = btn.getAttribute('data-desc') || '';
                var file = btn.getAttribute('data-file') || '';
                var flag = btn.getAttribute('data-flag') || '';
                openViewLevelModal(title, desc, file, flag);
            });

                // Table pagination: paginate rows (exclude header) with page buttons (independent per table)
                function setupTablePagination(tableId, pagerId, perPage) {
                    var table = document.getElementById(tableId);
                    var pager = document.getElementById(pagerId);
                    if (!table || !pager) return;
                    var allRows = Array.from(table.querySelectorAll('tr'));
                    var dataRows = allRows.filter(function(r){ return r.querySelectorAll('th').length === 0; });
                    var total = dataRows.length;
                    var totalPages = Math.max(1, Math.ceil(total / perPage));

                    // container is fixed-size via CSS (.table-scroll); ensure overflow hidden
                    var container = table.closest('.table-scroll') || table.parentElement;
                    if (container) container.style.overflow = 'hidden';

                    // Dynamic height adjuster to remove excess whitespace and fit visible rows (responsive)
                    function adjustHeight() {
                        if (!container) return;
                        // Measure header height (assume first row with THs)
                        var headerRow = table.querySelector('tr th') ? table.querySelector('tr') : null;
                        var headerH = headerRow ? headerRow.getBoundingClientRect().height : 0;
                        // Visible data rows on current page
                        var visible = Array.from(table.querySelectorAll('tr')).filter(function(r){
                            return r.querySelectorAll('th').length === 0 && r.style.display !== 'none';
                        });
                        var rowsH = 0;
                        visible.forEach(function(r){ rowsH += r.getBoundingClientRect().height; });
                        // Extra space for internal padding + potential scrollbar tolerance
                        var extra = 14; // px
                        container.style.height = (headerH + rowsH + extra) + 'px';
                    }
                    // Debounced resize handler
                    var resizeTO = null;
                    function onResize() {
                        if (resizeTO) clearTimeout(resizeTO);
                        resizeTO = setTimeout(adjustHeight, 120);
                    }
                    window.addEventListener('resize', onResize);

                    function showPage(page) {
                        if (page < 1) page = 1;
                        if (page > totalPages) page = totalPages;
                        // Make changes immediately (no CSS transition or animation)
                        if (table) {
                            table.style.transition = 'none';
                            table.style.animation = 'none';
                        }
                        dataRows.forEach(function(r, i){
                            var pageIndex = Math.floor(i / perPage) + 1;
                            r.style.transition = 'none';
                            r.style.animation = 'none';
                            r.style.display = (pageIndex === page) ? '' : 'none';
                        });
                        renderPager(page);
                        adjustHeight();
                    }

                    function renderPager(current) {
                        pager.innerHTML = '';
                        // prev
                        var prev = document.createElement('button'); 
                        prev.className = 'cta-btn'; 
                        prev.textContent = '«'; 
                        prev.disabled = (current === 1);
                        prev.addEventListener('click', function(){ showPage(current - 1); }); 
                        pager.appendChild(prev);
                        // page numbers
                        for (var p = 1; p <= totalPages; p++) {
                            (function(page){
                                var b = document.createElement('button');
                                b.className = 'cta-btn';
                                if (page === current) b.classList.add('current-page');
                                b.style.margin = '0 4px';
                                b.textContent = page;
                                b.disabled = (total === 0) || (totalPages === 1 && page === 1 && total <= perPage);
                                b.addEventListener('click', function(){ showPage(page); });
                                pager.appendChild(b);
                            })(p);
                        }
                        // next
                        var next = document.createElement('button'); 
                        next.className = 'cta-btn'; 
                        next.textContent = '»'; 
                        next.disabled = (current === totalPages);
                        next.addEventListener('click', function(){ showPage(current + 1); }); 
                        pager.appendChild(next);
                    }

                    // always show pager (buttons will be disabled appropriately)
                    pager.style.display = 'inline-flex';
                    // show first page by default
                    showPage(1);
                    // Initial height adjustment fallback if rows are fewer than perPage
                    adjustHeight();
                }
                // Initialize pagination for both tables independently (6 items per page)
                setupTablePagination('teamsTable', 'teamsPager', 6);
                setupTablePagination('levelsTable', 'levelsPager', 6);
        });

        // View Level modal control
        function openViewLevelModal(title, descr, fileNome, flag) {
            var modal = document.getElementById('viewLevelModal');
            if (!modal) return;
            document.getElementById('view-level-title').textContent = title || '';
            document.getElementById('view-level-desc').textContent = descr || '';
            document.getElementById('view-level-file').textContent = fileNome || '—';
            document.getElementById('view-level-flag').textContent = flag || '—';
            setTimeout(function(){ modal.classList.add('show'); }, 10);
            document.body.style.overflow = 'hidden';
            var focusEl = modal.querySelector('button, a, input, textarea'); if (focusEl) focusEl.focus();
        }
        function closeViewLevelModal() {
            var modal = document.getElementById('viewLevelModal');
            if (!modal) return;
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
        var fineGioco = <?php echo $timestampFine ? $timestampFine : 'null'; ?>;
        var inizioGioco = <?php echo $inizioGioco ? strtotime($inizioGioco) : 'null'; ?>;
        var durataGioco = <?php echo $durataGioco ? intval($durataGioco) : 'null'; ?>;
        function aggiornaAdminTimer() {
            if (!fineGioco || !inizioGioco || !durataGioco) return;
            var now = Math.floor(Date.now() / 1000);
            var diff = fineGioco - now;
            var tot = durataGioco * 60;
            var elapsed = now - inizioGioco;
            var perc = Math.max(0, Math.min(1, 1 - (elapsed / tot)));
            var bar = document.getElementById('admin-timer-bar');
            var text = document.getElementById('admin-timer-text');
            if (bar) bar.style.width = (perc * 100) + "%";
            if (text) {
                if (diff > 0) {
                    var min = Math.floor(diff / 60);
                    var sec = diff % 60;
                    text.textContent = min + "m " + (sec < 10 ? "0" : "") + sec + "s";
                } else {
                    text.textContent = "Tempo scaduto!";
                    if (bar) bar.style.width = "0%";
                }
            }
        }
        setInterval(aggiornaAdminTimer, 1000);
        aggiornaAdminTimer();

        // Auto-refresh countdown with pause/resume
        var refreshIntervalMs = 60000; // 1 minuto
        var refreshRemainingMs = refreshIntervalMs;
        var autoRefreshEnabled = (localStorage.getItem('adminAutoRefreshEnabled') !== 'false');
        var countdownEl = document.getElementById('refresh-countdown');
        var toggleBtn = document.getElementById('toggle-refresh');
        var refreshTicker = null;

        function formatMMSS(ms) {
            var totalSec = Math.max(0, Math.floor(ms / 1000));
            var m = Math.floor(totalSec / 60);
            var s = totalSec % 60;
            return (m > 0 ? m + 'm ' : '') + (s < 10 ? '0' : '') + s + 's';
        }

        function updateRefreshUI() {
            if (countdownEl) {
                countdownEl.textContent = autoRefreshEnabled ? formatMMSS(refreshRemainingMs) : 'in pausa';
            }
            if (toggleBtn) {
                if (autoRefreshEnabled) {
                    toggleBtn.textContent = '⏸️ Pausa';
                    toggleBtn.style.background = '#90a4ae';
                } else {
                    toggleBtn.textContent = '▶️ Riprendi';
                    toggleBtn.style.background = '#43a047';
                }
            }
        }

        function startRefreshTicker() {
            if (refreshTicker) clearInterval(refreshTicker);
            refreshTicker = setInterval(function() {
                if (!autoRefreshEnabled) return;
                refreshRemainingMs -= 1000;
                if (refreshRemainingMs <= 0) {
                    window.location.replace(window.location.pathname);
                    return;
                }
                updateRefreshUI();
            }, 1000);
        }

        function resetCountdown() {
            refreshRemainingMs = refreshIntervalMs;
            updateRefreshUI();
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                autoRefreshEnabled = !autoRefreshEnabled;
                localStorage.setItem('adminAutoRefreshEnabled', autoRefreshEnabled ? 'true' : 'false');
                if (autoRefreshEnabled) {
                    resetCountdown();
                }
                updateRefreshUI();
            });
        }

        // Initialize UI and ticker
        resetCountdown();
        startRefreshTicker();

        // Flag reveal/edit logic
        document.querySelectorAll('.flag-wrapper').forEach(function(wrapper){
            var masked = wrapper.querySelector('.flag-masked');
            var editor = wrapper.querySelector('.flag-editor');
            var editable = wrapper.getAttribute('data-editable') === '1';
            var flagValue = wrapper.getAttribute('data-flag');
            if (!wrapper) return;
            wrapper.addEventListener('click', function(e){
                // If already opened, ignore additional clicks outside inputs
                if (wrapper.classList.contains('open')) return;
                wrapper.classList.add('open');
                if (masked) masked.style.display = 'none';
                if (editor) {
                    editor.style.display = 'inline-block';
                    // If non-editable (gioco avviato), just show value
                    if (!editable) {
                        var spanVal = editor.querySelector('.flag-value');
                        if (spanVal) spanVal.textContent = flagValue;
                    } else {
                        var input = editor.querySelector('input[name="new_flag"]');
                        if (input) input.focus();
                    }
                }
            });
        });
    </script>
</body>
</html>