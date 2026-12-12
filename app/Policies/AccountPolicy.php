<?php

namespace App\Policies;

/** Account: owned by the user; another user's answers 404 (OwnedByUserPolicy). */
class AccountPolicy extends OwnedByUserPolicy {}
