<?php
/**
 * Properties Italian Lexicon Entries for dateAgo
 *
 * @package dateago
 * @subpackage lexicon
 */
$_lang['da_input'] = 'Data da elaborare';
$_lang['da_dateFormat'] = 'Formato data predefinito.';
$_lang['da_dateDay'] = 'Indica la sostituzione di «Oggi», «Ieri», «Domani». In questo formato «day» sarà sostituito dal valore corrispondente.';
$_lang['da_dateNow'] = 'Numero di secondi durante i quali l’evento ha lo stato «Adesso»';
$_lang['da_dateMinutes'] = 'Numero di minuti durante i quali l’evento ha lo stato «... minuti fa»';
$_lang['da_dateHours'] = 'Numero di ore durante le quali l’evento ha lo stato «... ore fa»';
$_lang['da_current'] = 'Timestamp di riferimento («adesso») per i calcoli relativi. Vuoto = ora corrente; 0 è valido (epoca Unix); un valore non interpretabile ricade sull’ora corrente (con registrazione nel log).';
$_lang['da_dateDays'] = 'Numero di giorni durante i quali l’evento ha lo stato «... giorni fa». 0 = disabilitato.';
$_lang['da_dateWeeks'] = 'Numero di settimane durante le quali l’evento ha lo stato «... settimane fa». 0 = disabilitato.';
$_lang['da_future'] = 'Mostrare le date future in modo simmetrico («tra 5 minuti») invece di solo Oggi/Domani. 1 = abilitato.';
$_lang['da_timezone'] = 'Fuso orario IANA per i confini dei giorni e i formati assoluti (es. Europe/Rome). Vuoto = fuso del server.';
$_lang['da_wrapTime'] = 'Racchiudere il risultato in <time datetime="...">. 1 = abilitato.';
$_lang['da_intl'] = 'Prendere i nomi dei mesi da IntlDateFormatter in base a cultureKey (ext-intl), altrimenti da_months. 1 = abilitato.';
$_lang['da_onInvalid'] = 'Comportamento per input non valido: empty (predefinito) oppure input (restituire l’input invariato).';
