<?php

namespace App\Services\Knowledge;

use RuntimeException;

/**
 * An uploaded file gave no usable text. The message is written for the person
 * who uploaded it.
 */
class UnreadableDocumentException extends RuntimeException {}
