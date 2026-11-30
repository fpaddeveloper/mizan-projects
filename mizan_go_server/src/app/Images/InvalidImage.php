<?php

namespace App\Images;

use RuntimeException;

/** The upload is not a photo we accept. The message can be shown to the user. */
class InvalidImage extends RuntimeException {}
