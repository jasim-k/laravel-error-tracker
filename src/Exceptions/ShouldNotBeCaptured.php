<?php

declare(strict_types=1);

namespace JasimK\LaravelErrorTracker\Exceptions;

/**
 * Application exceptions may implement this marker interface to opt out of
 * being captured by the error tracker, without needing to be listed in the
 * configuration file.
 */
interface ShouldNotBeCaptured
{
}
