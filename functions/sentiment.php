<?php
// functions/sentiment.php 
function analisaSentimen($teks) {
    if (empty($teks)) {
        return ['sentiment' => 'NEUTRAL', 'rekomendasi' => 'HOLD', 'score' => 0];
    }

    $teks = strtolower($teks);

    // Kata positif 
    $positif = [
        "naik", "positif", "bagus", "untung", "bullish", "beli", "rekomendasi beli",
        "cerah", "kuat", "potensi", "naik tajam", "baik", "sukses", "meningkat", 
        "rally", "surge", "growth", "strong", "upgrade", "profit", "mantap"
    ];

    // Kata negatif 
    $negatif = [
        "turun", "negatif", "rugi", "bearish", "jual", "krisis", "turun tajam", 
        "risiko", "jelek", "drop", "crash", "lemah", "buruk", "menurun", "downgrade",
        "loss", "red", "weak", "fall", "decline"
    ];

    $score_pos = 0;
    $score_neg = 0;

    foreach ($positif as $kata) {
        if (strpos($teks, $kata) !== false) $score_pos += 2;   // bobot lebih besar
    }
    foreach ($negatif as $kata) {
        if (strpos($teks, $kata) !== false) $score_neg += 2;
    }

    $total_score = $score_pos - $score_neg;

    if ($total_score >= 3) {
        return ['sentiment' => 'POSITIVE', 'rekomendasi' => 'BUY', 'score' => $total_score];
    } elseif ($total_score <= -3) {
        return ['sentiment' => 'NEGATIVE', 'rekomendasi' => 'SELL', 'score' => $total_score];
    } else {
        return ['sentiment' => 'NEUTRAL', 'rekomendasi' => 'HOLD', 'score' => $total_score];
    }
}
?>