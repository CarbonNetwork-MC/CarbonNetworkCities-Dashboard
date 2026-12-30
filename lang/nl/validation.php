<?php

// Rules that are not listed here use the English text of Laravel. Add a rule when a form starts using it.
return [
    'between' => [
        'numeric' => ':Attribute moet tussen :min en :max liggen.',
    ],
    'confirmed' => 'De bevestiging van :attribute komt niet overeen.',
    'current_password' => 'Het wachtwoord is onjuist.',
    'email' => 'Vul een geldig e-mailadres in.',
    'in' => 'De gekozen waarde voor :attribute is ongeldig.',
    'integer' => ':Attribute moet een geheel getal zijn.',
    'max' => [
        'string' => ':Attribute mag niet langer zijn dan :max tekens.',
    ],
    'min' => [
        'string' => ':Attribute moet minstens :min tekens lang zijn.',
    ],
    'password' => [
        'letters' => ':Attribute moet minstens één letter bevatten.',
        'mixed' => ':Attribute moet minstens één hoofdletter en één kleine letter bevatten.',
        'numbers' => ':Attribute moet minstens één cijfer bevatten.',
        'symbols' => ':Attribute moet minstens één speciaal teken bevatten.',
        'uncompromised' => 'Dit wachtwoord komt voor in een datalek. Kies een ander wachtwoord.',
    ],
    'required' => 'Vul :attribute in.',
    'string' => ':Attribute moet tekst zijn.',
    'unique' => ':Attribute is al in gebruik.',

    'attributes' => [
        'code' => 'koppelcode',
        'current_password' => 'huidig wachtwoord',
        'email' => 'e-mailadres',
        'item_id' => 'item',
        'quantity' => 'aantal',
        'username' => 'spelersnaam',
        'email_password' => 'huidig wachtwoord',
        'locale' => 'taal',
        'name' => 'naam',
        'password' => 'wachtwoord',
    ],
];
