<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

/**
 * The location is outside the National Weather Service's area (it only covers the US).
 */
final class LocationNotCovered extends WeatherAlertsUnavailable {}
