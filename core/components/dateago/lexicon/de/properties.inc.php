<?php
/**
 * Properties German Lexicon Entries for dateAgo. By exside.
 *
 * @package dateago
 * @subpackage lexicon
 */
$_lang['da_input'] = 'Standardmässig da übergebene Datum von publishedon, createdon etc., kann hier manuell gesetzt werden.';
$_lang['da_dateFormat'] = 'Standard Datumsformat (Systemeinstellung "locale" richtig setzen!).';
$_lang['da_dateDay'] = 'Dient dazu Angaben wie "Heute", "Gestern", "Morgen" zu ersetzen. "day" dient hier als Platzhalter und wird mit dem entsprechenden Lexikoneintrag ersetzt.';
$_lang['da_dateNow'] = 'Anzahl Sekunden während Status "Gerade jetzt" angezeigt werden soll.';
$_lang['da_dateMinutes'] = 'Anzahl Minuten während Status "vor ... Minuten" angezeigt werden soll.';
$_lang['da_dateHours'] = 'Anzahl Stunden während Status "vor ... Stunden" angezeigt werden soll.';
$_lang['da_current'] = 'Referenz-Zeitstempel ("Jetzt") für relative Berechnungen. Leer = aktuelle Zeit; 0 ist gültig (Unix-Epoche); nicht parsebare Werte fallen auf die aktuelle Zeit zurück (mit Log-Eintrag).';
$_lang['da_dateDays'] = 'Anzahl Tage, während Status "vor ... Tagen" angezeigt werden soll. 0 = deaktiviert.';
$_lang['da_dateWeeks'] = 'Anzahl Wochen, während Status "vor ... Wochen" angezeigt werden soll. 0 = deaktiviert.';
$_lang['da_future'] = 'Zukünftige Daten symmetrisch anzeigen ("in 5 Minuten") statt nur Heute/Morgen. 1 = aktiviert.';
$_lang['da_timezone'] = 'IANA-Zeitzone für Tagesgrenzen und absolute Formate (z.B. Europe/Moscow). Leer = Server-Zeitzone.';
$_lang['da_wrapTime'] = 'Ergebnis in <time datetime="..."> einbetten. 1 = aktiviert.';
$_lang['da_intl'] = 'Monatsnamen aus IntlDateFormatter nach cultureKey (ext-intl), sonst da_months. 1 = aktiviert.';
$_lang['da_onInvalid'] = 'Verhalten bei nicht erkennbarem Datum: empty (Standard) oder input (Eingabe unverändert zurückgeben).';