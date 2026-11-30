<?php

namespace App\Race;

/** Who is ranked: people with the user's role, or everybody. */
enum RaceScope: string
{
    case MyRole = 'my_role';
    case TopPerson = 'top_person';
}
