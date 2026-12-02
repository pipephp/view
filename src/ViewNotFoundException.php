<?php

declare(strict_types=1);

namespace Pipe;

/** Thrown when a template does not exist or lies outside the views directory. */
class ViewNotFoundException extends \RuntimeException
{
}
