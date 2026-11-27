<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use RuntimeException;

/**
 * Weather alerts couldn't be read for a location.
 */
class WeatherAlertsUnavailable extends RuntimeException {}
