<?php

namespace App\Documents;

use RuntimeException;

/** The file cannot be used. The message is written for the person who uploaded it. */
final class UnreadablePdf extends RuntimeException {}
