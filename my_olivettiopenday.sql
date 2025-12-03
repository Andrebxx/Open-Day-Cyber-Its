-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Creato il: Dic 01, 2025 alle 11:43
-- Versione del server: 8.0.36
-- Versione PHP: 8.0.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `my_olivettiopenday`
--

-- --------------------------------------------------------

--
-- Struttura della tabella `Configurazione`
--

CREATE TABLE `Configurazione` (
  `chiave` varchar(50) NOT NULL,
  `valore` varchar(50) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dump dei dati per la tabella `Configurazione`
--

INSERT INTO `Configurazione` (`chiave`, `valore`) VALUES
('gioco_avviato', '0'),
('inizio_gioco', ''),
('durata_gioco', ''),
('mostra_risultati', '0'),
('mostra_spiegazione', '0'),
('livello_spiegazione', '1'),
('fine_generale', '0');

-- --------------------------------------------------------

--
-- Struttura della tabella `Livelli`
--

CREATE TABLE `Livelli` (
  `id` int NOT NULL,
  `titolo` varchar(100) NOT NULL,
  `descrizione` text NOT NULL,
  `file_nome` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `punteggioL` int NOT NULL,
  `flag` varchar(100) NOT NULL,
  `visibile` tinyint(1) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dump dei dati per la tabella `Livelli`
--

INSERT INTO `Livelli` (`id`, `titolo`, `descrizione`, `file_nome`, `punteggioL`, `flag`, `visibile`) VALUES
(1, 'The Legend of the Hidden Code', 'Nel mondo di Hyrule non tutto è come appare. Alcuni segreti si nascondono dietro la facciata proprio come un cuore segreto dietro una parete di mattoni. Non limitarti a guardare; scava nel profondo per trovare la verità.', 'the_legend_of_hidden_code.png', 100, 'flag{7h3_m4573r_5w0rd}', 0),
(3, 'There Is No Spoon', 'Neo ha ricevuto un messaggio segreto dal mondo reale ma gli Agenti lo hanno nascosto nel codice della simulazione. Solo chi sa dove guardare potrà trovarlo.', 'there_is_no_spoon.html', 250, 'flag{00_73_173_1}', 0),
(2, 'Gruppi Hacker', 'Un attacco informatico senza precedenti ha compromesso le nostre difese digitali. Un nuovo gruppo hacker è apparso improvvisamente sulla scena, sferrando un colpo potente e lasciando poche tracce dietro di sé. I nostri analisti hanno cercato di identificare gli autori, ma invano: ogni pista si è dissolta rapidamente. Siamo riusciti ad estrarre i nomi di tutti i gruppi hacker che hanno effettuato attacchi negli ultimi anni, sicuramente al suo interno c\'è anche il gruppo che stiamo cercando. La vostra missione è cruciale: analizzate il documento e scoprite chi si nasconde dietro questo nuovo pericolo digitale prima che colpisca di nuovo. \nLa flag è così composta: flag{Nome_Gruppo_Hacker}', 'gruppi_hacker.csv', 150, 'flag{Omega_Group}', 0),
(4, 'CSV Trap', 'Abbiamo trovato un file di cui non si capisce il contenuto, riesci a capirlo?\n\n', 'flag.csv', 350, 'flag{c5v_h1dd3n}', 0),
(5, 'Key to the Boss', 'Sei riuscito a trovare quella che ritieni essere la lista delle password aziendali di una piccola impresa. Il tuo obiettivo è quello di capire quale potrebbe essere quella del CEO dell’azienda, il signor Rossi. Hai mandato un tuo collega (B) a parlare con il segretario dell’azienda per trovare delle informazioni che potrebbero esserti utili, e questo è quello che ti riporta.', 'Dialogo_con_il_guardiano_del_CEO.pdf,Password_nascoste.pdf', 450, 'flag{Holly_&_Benji_1}', 0),
(6, 'Mystery Code', 'Un partecipante di Squid Game ha trovato un piccolo biglietto nascosto sotto il suo letto scritto in un codice incomprensibile. Il biglietto sembra contenere un indizio segreto sul prossimo gioco che lui e gli altri partecipanti dovranno affrontare ma nessuno sa come leggerlo.\n\nIl messaggio nel biglietto è: synt{7u3_134f7_p4a_j4gpu_7u3_s10j_j4ea3!}\nRiuscirai a ricostruire ciò che è stato alterato?', '', 700, 'flag{7h3_134s7_c4n_w4tch_7h3_f10w_w4rn3!}', 0),
(14, 'Un avvertimento', 'Cos’è questo? Una frase misterios6? Un geroglific4? Dicono sia un avvertimento sul nostro futuro, ma nessuno sa da dove cominciare.\r\n\r\nZmxhZ3tub25fZXNpc3RlX3VuX3BpYW5ldGFfYl9lIG5lYW5jaGVfdW5fcGlhbm9fY30=', '', 300, 'flag{non_esiste_un_pianeta_b_e_neanche_un_piano_c}', 1),
(13, 'I nostri mari', 'Tonnellate di plastica galleggiano in mezzo all’oceano. La plastica arriva dai fiumi, dalle coste e dalle imbarcazioni; le correnti la concentrano in enormi accumuli che frammentano la materia in microplastiche, letali per fauna e ecosistemi marini. Questi accumuli arrivano a formare addirittura delle vere e proprie isole. Sarebbero da vedere! ce n\'è una che è grande circa 8 volte l\'Italia e non è neanche la più grande!! 30°S, 125°W ? si ma la corrente e i venti le trascinano continuamente... L’inquinamento plastico è una delle emergenze ambientali più gravi: le sostanze chimiche e i rifiuti soffocano specie marine, alterano le catene alimentari e viaggiano per migliaia di chilometri.', '', 150, 'flag{south_pacific_garbage_patch}', 1),
(15, 'Possiamo farlo tutti', 'Finalmente una soluzione semplice da compiere, alla portata di tutti, basta un anagramma.\r\n\r\nlatE rano n c ppa rtien. E: sia m0s0 L0 0s piti temp0 ra Nei di un e0 sis temA. 0g n fo Re. staab ,bat tuta,0gn ima in quina t0, raC 0n.ta a n0s Tra i.rres p0ns Abi lità um Ana', '', 500, 'flag{riciclare}', 1),
(16, 'Il consumatore nascosto', 'Questo articolo è stato corrotto, risulta incompleto; ma chi consuma cosa?? Non si legge molto… Eppure, pare che qualcuno — o qualcosa — stia generando emissioni pari a quelle di una grande città.\r\n\r\nOgni tanto vengono chiamati in causa perché anche loro, come qualsiasi dispositivo digitale, producono emissioni di gas serra. Le console di gioco, come i server che servono per ospitare i videogame online, hanno un costo in termini di CO2 sia nella fase di costruzione sia durante il loro uso per l\'energia che consumano. ------- di recente ha calcolato che un XXXXXXX nel complesso ne genera circa -- chili, l\'equivalente di un viaggio in macchina di circa --- chilometri. Poco alla fine. Il risultato però va moltiplicato per i 237 milioni di ------- prodotti da ---- nel ---- di quel modello. Si arriva così ad emissioni di una città da ----- milioni di abitanti.', '', 100, 'flag{iphone_14}', 1),
(17, 'Alla ricerca della discarica perduta', 'È appena arrivata una foto di una discarica abusiva di rifiuti elettronici: computer, monitor, cavi e schede madri abbandonati che rilasciano sostanze tossiche nel terreno e nell’aria.\r\n\r\nI rifiuti elettronici sono tra le forme di inquinamento più gravi e in crescita nel mondo: contengono metalli pesanti come piombo, mercurio e cadmio, che contaminano suolo e falde e mettono a rischio la salute di chi vive o lavora in queste aree.\r\n\r\nRipulire una discarica così significa prima mappare e separare i materiali, poi smaltire in modo controllato le componenti pericolose e infine bonificare il terreno.\r\n\r\nÈ un processo lungo, costoso e spesso invisibile, ma indispensabile per restituire dignità e sicurezza a territori compromessi dai nostri scarti tecnologici.\r\n\r\nMa il primo passo, ora, è trovarla.', 'alla_ricerca_della_discarica_perduta.png', 150, 'flag{kumasi}', 1),
(18, 'La voce della foresta', 'La foresta è un’enorme rete di vita: piante, animali, funghi e microrganismi convivono in equilibrio, ognuno con un ruolo unico. Quando questi equilibri si spezzano, la foresta non perde solo qualche specie: perde stabilità, resistenza ai cambiamenti e, un po’ alla volta, anche il suo futuro. A volte ascoltare non basta: serve leggere. Esiste uno strumento che trasforma i suoni in immagini… sai cos’è uno spettrogramma?', 'la_voce_della_foresta.mp3', 100, 'flag{biodiversita}', 1),
(19, 'Il cielo racconta', 'NonoStante i progressi nella mobilità elettrica, i piani del comune e le zTl sempre più estese, il cielo sopra milano rEsta più grigio che azzurro. Per una città ossessionata dai rankinG, dove tutto è “best”, “top”, “più green”, “più smart”, primeggiAre nella classifica dell’aria peggiore Non era certo l’obiettivo. Il traffico cittadinO è una delle principali fonti di inquinamento: Gli scarichi delle auto Rilasciano particolato e gas nocivi, che fAvoriscono smog, piogge acide e problemi respiratori, rendendo l’aria pericolosa anche quando non sembrerebbe. Le Foto mostrano tanto… ancora dI più se si riesce A “leggerle”', 'il_cielo_racconta.png', 100, 'flag{monossido_di_carbonio}', 1),
(20, 'Indovinello', '', 'indovinello.wav', 300, 'flag{aria}', 1),
(21, 'Invisibile agli occhi', 'Hai mai sentito parlare dell\'Intacture? lo stanno costruendo, dentro una grotta sotto terra perchè la roccia mantiene naturalmente una temperatura costante: così i server non hanno bisogno di essere raffreddati da impianti energivori. L’archivio digitale consuma molta meno elettricità rispetto a un data center tradizionale e la montagna diventa un enorme “climatizzatore naturale”. E non si vede. È tutto nascosto sotto la superficie', 'invisibile_agli_occhi.pdf', 300, 'flag{stoccaggio}', 1),
(22, 'Eco-Design', 'L’eco-design parte da una domanda semplice: davvero ci serve produrre tutto questo? Prima di creare un oggetto bisogna pensare a quanto durerà, se potrà essere riparato, e cosa succederà alla fine della sua vita. Un buon progetto non diventa rifiuto subito: passa di mano, si aggiusta, si trasforma.\r\n\r\nQuesto QR però non è stato progettato bene, ma il problema non è dento: è rimasto senza “aria” e per parlare ne ha bisogno.', 'eco-design.png', 500, 'flag{eco-design}', 1);

-- --------------------------------------------------------

--
-- Struttura della tabella `LivelliCompletati`
--

CREATE TABLE `LivelliCompletati` (
  `id` int NOT NULL,
  `squadra_nome` varchar(100) NOT NULL,
  `livello_id` int NOT NULL,
  `completato_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struttura della tabella `Squadra`
--

CREATE TABLE `Squadra` (
  `id` int NOT NULL,
  `nome` varchar(20) NOT NULL,
  `passwd` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `punti` int NOT NULL DEFAULT '0',
  `test_finito` tinyint(1) NOT NULL DEFAULT '0',
  `tempo_fine` datetime DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dump dei dati per la tabella `Squadra`
--

INSERT INTO `Squadra` (`id`, `nome`, `passwd`, `punti`, `test_finito`, `tempo_fine`) VALUES
(1, 'admin', 'itsOlivetti', 0, 0, NULL),
(46, 'WindWire', 'F8sN4gWz', 0, 0, NULL),
(45, 'RecycleUnit', 'Tk3pL9aE', 0, 0, NULL),
(44, 'LeafPacket', 'rT2hJ5vM', 0, 0, NULL),
(43, 'TreeReset', 'qB9tM6cW', 0, 0, NULL),
(42, 'SolarCore', 'mH4zQ1Bt', 0, 0, NULL),
(41, 'EcoCode', 'Zp3aL8Rt', 0, 0, NULL),
(40, 'GreenByte', 'aF7kP2dQ', 0, 0, NULL),
(47, 'BioWall', 'J5lC2vRk', 0, 0, NULL),
(48, 'HydroHash', 'pN3wK8dS', 0, 0, NULL),
(49, 'GreenRoot', 'Z4cH7mBb', 0, 0, NULL),
(50, 'EcoPulse', 'L7xF3bQp', 0, 0, NULL),
(51, 'SunCompute', 'R9mT2cHw', 0, 0, NULL),
(52, 'ForestLink', 'K3pV8nSd', 0, 0, NULL),
(53, 'CleanNode', 'B6tH4wQz', 0, 0, NULL),
(54, 'AirMatrix', 'V2cJ9mTr', 0, 0, NULL),
(55, 'GreenStack', 'M8qF1zLp', 0, 0, NULL),
(56, 'TerraBit', 'S4hN7gPk', 0, 0, NULL),
(57, 'BioCircuit', 'Q5vL3tRw', 0, 0, NULL),
(58, 'EcoStream', 'P1kD6bMn', 0, 0, NULL),
(59, 'SolarNet', 'W9sJ2cHt', 0, 0, NULL);

--
-- Indici per le tabelle scaricate
--

--
-- Indici per le tabelle `Configurazione`
--
ALTER TABLE `Configurazione`
  ADD PRIMARY KEY (`chiave`);

--
-- Indici per le tabelle `Livelli`
--
ALTER TABLE `Livelli`
  ADD PRIMARY KEY (`id`);

--
-- Indici per le tabelle `LivelliCompletati`
--
ALTER TABLE `LivelliCompletati`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `squadra_nome` (`squadra_nome`,`livello_id`);

--
-- Indici per le tabelle `Squadra`
--
ALTER TABLE `Squadra`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT per le tabelle scaricate
--

--
-- AUTO_INCREMENT per la tabella `Livelli`
--
ALTER TABLE `Livelli`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT per la tabella `LivelliCompletati`
--
ALTER TABLE `LivelliCompletati`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=167;

--
-- AUTO_INCREMENT per la tabella `Squadra`
--
ALTER TABLE `Squadra`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
