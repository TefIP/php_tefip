<?php

declare(strict_types=1);

namespace TefIP\Exception;

use InvalidArgumentException;

final class ValidationException extends InvalidArgumentException implements TefIPException {}
