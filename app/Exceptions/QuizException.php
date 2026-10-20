<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A user-facing quiz rule violation. The code is the HTTP status to return;
 * anything else (DB/filesystem errors) must not be shown to the client.
 */
class QuizException extends RuntimeException {}
