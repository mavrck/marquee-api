<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use RuntimeException;

/**
 * Open-Meteo's place search can't be reached or answered with an error. The message
 * is safe to show to the user.
 */
final class PlaceSearchUnavailable extends RuntimeException {}
