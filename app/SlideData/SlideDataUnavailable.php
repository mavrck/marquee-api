<?php

declare(strict_types=1);

namespace App\SlideData;

use RuntimeException;

/**
 * Nothing usable to show for a slide right now. The API answers 503 and the device
 * skips the slide (or reuses data it already has).
 */
final class SlideDataUnavailable extends RuntimeException {}
