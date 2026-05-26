<?php
// Připojení k databázi
$host = 'localhost';
$db   = 'sprava_kurzu';
$user = 'root'; 
$pass = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
} catch (PDOException $e) {
    die("Chyba připojení: " . $e->getMessage());
}

// mesic/rok
$current_month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
$current_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');


if ($current_month < 1) {
    $current_month = 12;
    $current_year--;
} elseif ($current_month > 12) {
    $current_month = 1;
    $current_year++;
}


$months = ['Leden', 'Únor', 'Březen', 'Duben', 'Květen', 'Červen', 
           'Červenec', 'Srpen', 'Září', 'Říjen', 'Listopad', 'Prosinec'];
$month_name = $months[$current_month - 1];

$first_day = mktime(0, 0, 0, $current_month, 1, $current_year);
$num_days = date('t', $first_day);
$day_of_week = date('N', $first_day);
$start_day = $day_of_week - 1;


$prev_month = $current_month - 1;
$prev_year = $current_year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $current_month + 1;
$next_year = $current_year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

// Zpráva
$zprava = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['akce'])) {
    if ($_POST['akce'] == 'pridat_kurz_datum') {
        $stmt = $pdo->prepare("INSERT INTO kurzy_terminy (kurz_id, datum) VALUES (?, ?)");
        $datum = $current_year . '-' . str_pad($current_month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($_POST['den'], 2, '0', STR_PAD_LEFT);
        try {
            $stmt->execute([$_POST['kurz_id'], $datum]);
            $zprava = "✓ Termín přidán na " . $_POST['den'] . ". " . $month_name;
        } catch (Exception $e) {
            $zprava = "⚠ Tento termín již existuje";
        }
    } elseif ($_POST['akce'] == 'smazat_kurz_datum') {
        $stmt = $pdo->prepare("DELETE FROM kurzy_terminy WHERE id = ?");
        $stmt->execute([$_POST['termin_id']]);
        $zprava = "✓ Termín byl odstraněn z kalendáře";
    }
}

// Ziskani kurzu
$vsechny_kurzy_result = $pdo->query("SELECT k.*, l.jmeno as lektor_jmeno FROM kurzy k LEFT JOIN lektori l ON k.lektor_id = l.id ORDER BY k.nazev");
$vsechny_kurzy = $vsechny_kurzy_result->fetchAll(PDO::FETCH_ASSOC);


$terminy_result = $pdo->query("SELECT kt.*, k.nazev FROM kurzy_terminy kt LEFT JOIN kurzy k ON kt.kurz_id = k.id WHERE MONTH(kt.datum) = $current_month AND YEAR(kt.datum) = $current_year ORDER BY kt.datum");
$terminy = $terminy_result->fetchAll(PDO::FETCH_ASSOC);

// vytvoření pole pro rychlé hledání termínů podle dne
$terminy_by_day = [];
foreach ($terminy as $termin) {
    $den = (int)date('d', strtotime($termin['datum']));
    if (!isset($terminy_by_day[$den])) {
        $terminy_by_day[$den] = [];
    }
    $terminy_by_day[$den][] = $termin;
}

$today = date('d');
$today_month = date('m');
$today_year = date('Y');
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Správa kurzů - Kalendář</title>
    <link rel="stylesheet" href="kurzy_kalendar.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Správa kurzů</h1>
            <div class="header-nav">
                <a href="evidence.php">← Zpět na evidenci</a>
            </div>
        </div>

        <?php if ($zprava): ?>
            <div class="zprava"><?php echo htmlspecialchars($zprava); ?></div>
        <?php endif; ?>

        <div class="content">
            <div class="calendar-wrapper">
                <div class="calendar-header">
                    <h2><?php echo $month_name; ?></h2>
                    <div class="calendar-nav">
                        <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>">←</a>
                        <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>">→</a>
                    </div>
                    <div class="calendar-year"><?php echo $current_year; ?></div>
                </div>

                <div class="calendar">
                    <?php
                    $days_names = ['Po', 'Út', 'St', 'Čt', 'Pá', 'So', 'Ne'];
                    foreach ($days_names as $day_name) {
                        echo '<div class="day-header">' . $day_name . '</div>';
                    }

                    // Prázdná pole před prvním dnem
                    for ($i = 0; $i < $start_day; $i++) {
                        echo '<div class="day other-month"></div>';
                    }

                    
                    for ($day = 1; $day <= $num_days; $day++) {
                        $is_today = ($day == $today && $current_month == $today_month && $current_year == $today_year);
                        $class = $is_today ? 'day today' : 'day';
                        
                        echo '<div class="' . $class . '" onclick="selectDay(' . $day . ')">';
                        echo '<div class="day-num">' . $day . '</div>';
                        
                        
                        if (isset($terminy_by_day[$day])) {
                            echo '<div class="day-kurzy">';
                            foreach ($terminy_by_day[$day] as $termin) {
                                echo '<span class="kurz-badge">';
                                echo '<span class="kurz-badge-text">' . htmlspecialchars(substr($termin['nazev'], 0, 12)) . '</span>';
                                echo '<form method="POST" style="display: inline; margin: 0;" onsubmit="return confirm(\'Opravdu odstranit tento termín?\');">';
                                echo '<input type="hidden" name="akce" value="smazat_kurz_datum">';
                                echo '<input type="hidden" name="termin_id" value="' . $termin['id'] . '">';
                                echo '<button type="submit" class="kurz-badge-btn" title="Odstranit">×</button>';
                                echo '</form>';
                                echo '</span>';
                            }
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    }

                    
                    $total_cells = $start_day + $num_days;
                    $remaining = (7 - ($total_cells % 7)) % 7;
                    for ($i = 0; $i < $remaining; $i++) {
                        echo '<div class="day other-month"></div>';
                    }
                    ?>
                </div>
            </div>

            <div class="right-panel">
                <h3>Přiřadit kurz</h3>
                <form method="POST">
                    <input type="hidden" name="akce" value="pridat_kurz_datum">
                    <input type="hidden" name="den" id="selected_den" value="<?php echo date('d'); ?>">
                    
                    <div class="form-group">
                        <label>Vybraný den: <strong id="selected_day_display"><?php echo date('d'); ?>. <?php echo $month_name; ?> <?php echo $current_year; ?></strong></label>
                    </div>

                    <div class="form-group">
                        <label for="kurz">Vyberte kurz *</label>
                        <select id="kurz" name="kurz_id" required onchange="updateKurzInfo()">
                            <option value="">-- Vyberte kurz --</option>
                            <?php foreach ($vsechny_kurzy as $kurz): ?>
                                <option value="<?php echo $kurz['id']; ?>" data-lektor="<?php echo htmlspecialchars($kurz['lektor_jmeno'] ?? 'Bez lektora'); ?>">
                                    <?php echo htmlspecialchars($kurz['nazev']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="kurz-info" style="display: none;">
                        <label>Detaily kurzu:</label>
                        <div style="background: #f0f0f0; padding: 12px; border-radius: 6px; font-size: 13px;">
                            <p style="margin: 0;"><strong>Lektor:</strong> <span id="info-lektor">-</span></p>
                            <p style="margin: 5px 0 0;"><strong>Kapacita:</strong> <span id="info-kapacita">-</span></p>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Přiřadit kurz</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function selectDay(day) {
            document.getElementById('selected_den').value = day;
            const months = ['Leden', 'Únor', 'Březen', 'Duben', 'Květen', 'Červen', 
                           'Červenec', 'Srpen', 'Září', 'Říjen', 'Listopad', 'Prosinec'];
            const currentMonth = <?php echo $current_month; ?>;
            const currentYear = <?php echo $current_year; ?>;
            document.getElementById('selected_day_display').textContent = day + '. ' + months[currentMonth - 1] + ' ' + currentYear;
        }

        function updateKurzInfo() {
            const select = document.getElementById('kurz');
            const option = select.options[select.selectedIndex];
            const infoDiv = document.getElementById('kurz-info');
            
            if (select.value) {
                const lektor = option.getAttribute('data-lektor');
                document.getElementById('info-lektor').textContent = lektor;
                document.getElementById('info-kapacita').textContent = '30 studentů';
                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        }
    </script>
</body>
</html>
