<?php

namespace App\Policies;

/** Transaction: owned by the user; another user's answers 404 (OwnedByUserPolicy). */
class TransactionPolicy extends OwnedByUserPolicy {}
