<?php

/*
 * Deutsche Meldungen für die üblichen Regeln. Was hier fehlt, kommt aus dem Framework auf Englisch
 * (APP_FALLBACK_LOCALE), deshalb beim Einsatz einer neuen Regel hier ergänzen.
 */
return [
    'after' => ':Attribute muss nach dem :date liegen.',
    'after_or_equal' => ':Attribute darf nicht vor dem :date liegen.',
    'array' => ':Attribute ist ungültig.',
    'before' => ':Attribute muss vor dem :date liegen.',
    'before_or_equal' => ':Attribute darf nicht nach dem :date liegen.',
    'between' => [
        'array' => ':Attribute: Bitte :min bis :max Einträge wählen.',
        'file' => ':Attribute muss zwischen :min und :max Kilobyte groß sein.',
        'numeric' => ':Attribute muss zwischen :min und :max liegen.',
        'string' => ':Attribute muss zwischen :min und :max Zeichen lang sein.',
    ],
    'boolean' => ':Attribute muss ja oder nein sein.',
    'date' => ':Attribute ist kein gültiges Datum.',
    'date_format' => ':Attribute ist kein gültiges Datum.',
    'digits' => ':Attribute muss aus :digits Ziffern bestehen.',
    'distinct' => ':Attribute ist doppelt ausgewählt.',
    'email' => ':Attribute ist keine gültige E-Mail-Adresse.',
    'exists' => ':Attribute gibt es nicht mehr. Bitte neu auswählen.',
    'file' => ':Attribute muss eine Datei sein.',
    'filled' => ':Attribute darf nicht leer sein.',
    'in' => ':Attribute: Bitte einen Wert aus der Liste wählen.',
    'integer' => ':Attribute muss eine ganze Zahl sein.',
    'max' => [
        'array' => ':Attribute: Höchstens :max Einträge sind möglich.',
        'file' => ':Attribute darf höchstens :max Kilobyte groß sein.',
        'numeric' => ':Attribute darf höchstens :max sein.',
        'string' => ':Attribute darf höchstens :max Zeichen lang sein.',
    ],
    'mimes' => ':Attribute muss eine Datei vom Typ :values sein.',
    'mimetypes' => ':Attribute muss eine Datei vom Typ :values sein.',
    'min' => [
        'array' => ':Attribute: Mindestens :min Einträge sind nötig.',
        'file' => ':Attribute muss mindestens :min Kilobyte groß sein.',
        'numeric' => ':Attribute muss mindestens :min sein.',
        'string' => ':Attribute muss mindestens :min Zeichen lang sein.',
    ],
    'not_in' => ':Attribute ist nicht erlaubt.',
    'numeric' => ':Attribute muss eine Zahl sein.',
    'regex' => ':Attribute hat ein ungültiges Format.',
    'required' => ':Attribute fehlt noch.',
    'size' => [
        'array' => ':Attribute muss genau :size Einträge haben.',
        'file' => ':Attribute muss :size Kilobyte groß sein.',
        'numeric' => ':Attribute muss :size sein.',
        'string' => ':Attribute muss :size Zeichen lang sein.',
    ],
    'string' => ':Attribute muss ein Text sein.',
    'unique' => ':Attribute ist schon vergeben.',
    'uploaded' => ':Attribute konnte nicht hochgeladen werden.',
    'url' => ':Attribute ist keine gültige Internetadresse.',
];
